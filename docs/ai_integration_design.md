# 文档/附件层 AI 集成技术设计文档

> 版本：v1.0
> 作者：协作起草
> 状态：**待评审**
> 范围：发票识别（Sprint 1）+ 合同要素抽取（Sprint 2）

---

## 一、目标与非目标

### 1.1 目标
- 上传发票附件 → 自动识别关键字段并回填表单，减少人工录入 90%
- 上传合同 PDF → LLM 抽取关键要素并回填，减少人工录入 80%
- 所有 AI 结果强制人工二次确认，绝不"黑盒写库"
- 能力抽象化，后续可切换云厂商或本地模型

### 1.2 非目标
- 不做通用对话助手（与业务耦合低，价值有限）
- 不自动做任何决策（如"AI 认为合同有风险就拦截审批"），只做"建议 + 辅助"
- 不做附件全文检索（该能力由 ElasticSearch 等专项系统承担）

---

## 二、架构总览

### 2.1 分层

```
┌──────────────────────────────────────────────────┐
│  前端 Layui（add_wizard.html / ticket_add.html）  │
│  ┌────────────────┐                              │
│  │ "AI 识别" 按钮 │─── POST /ai/ocr/invoice ───┐│
│  └────────────────┘                            ││
└──────────────────────────────────────────────────┘
                                                 │
┌────────────────────────────────────────────────▼─┐
│  Controller 层                                    │
│  app/ai/controller/Ocr.php        invoice()       │
│  app/ai/controller/Extract.php    contract()      │
│  - 权限校验（home/api/ai_ocr）                     │
│  - 参数校验 / 文件大小限制                         │
│  - 请求聚合（调 Service + 返回 JSON）              │
└────────────────┬─────────────────────────────────┘
                 │
┌────────────────▼─────────────────────────────────┐
│  Service 层（业务无关）                           │
│  app/ai/service/OcrService.php     公共 OCR 驱动  │
│  app/ai/service/LlmService.php     公共 LLM 驱动  │
│  app/ai/service/InvoiceVerifier.php 发票核验+查重 │
│  - 供应商适配（Aliyun / Tencent / Baidu）         │
│  - 重试 / 超时 / 限流保护                          │
│  - 错误统一转业务异常                              │
└────────────────┬─────────────────────────────────┘
                 │
┌────────────────▼─────────────────────────────────┐
│  外部云服务                                       │
│  阿里云 OCR API / 通义千问 DashScope API          │
└──────────────────────────────────────────────────┘
```

### 2.2 目录结构

```
app/ai/
├── controller/
│   ├── Ocr.php                 # 发票/通用 OCR 接口
│   └── Extract.php             # LLM 抽取接口（合同/票据等）
├── service/
│   ├── OcrService.php          # OCR 抽象门面
│   ├── LlmService.php          # LLM 抽象门面
│   ├── driver/
│   │   ├── AliyunOcrDriver.php
│   │   ├── TencentOcrDriver.php
│   │   ├── QwenLlmDriver.php
│   │   └── GlmLlmDriver.php
│   ├── InvoiceVerifier.php     # 发票业务核验
│   └── PromptLibrary.php       # Prompt 模板集中管理
├── validate/
│   └── OcrValidate.php         # 文件大小/类型校验
└── exception/
    └── AiException.php         # AI 专用异常

config/
└── ai.php                      # AI 配置（见第七章）
```

---

## 三、数据库变更

### 3.1 新增表：`oa_ai_call_log`（AI 调用日志，用于审计和计费）

```sql
CREATE TABLE `oa_ai_call_log` (
  `id`           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `admin_id`     INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '调用用户ID',
  `company_id`   INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '归属公司',
  `scene`        VARCHAR(32)  NOT NULL DEFAULT '' COMMENT '场景 invoice/contract/general',
  `driver`       VARCHAR(32)  NOT NULL DEFAULT '' COMMENT 'aliyun/tencent/qwen',
  `file_id`      INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '关联附件ID',
  `prompt_hash`  CHAR(32)     NOT NULL DEFAULT '' COMMENT 'Prompt 模板 hash',
  `input_size`   INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '输入 token/字节数',
  `output_size`  INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '输出 token 数',
  `latency_ms`   INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '耗时(ms)',
  `status`       TINYINT      NOT NULL DEFAULT 0  COMMENT '0成功 1失败',
  `error_msg`    VARCHAR(500) NOT NULL DEFAULT '',
  `create_time`  INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_admin_time` (`admin_id`, `create_time`),
  KEY `idx_company_time` (`company_id`, `create_time`),
  KEY `idx_scene_time` (`scene`, `create_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='AI 调用日志';
```

### 3.2 新增表：`oa_invoice_dedup`（发票查重索引）

```sql
CREATE TABLE `oa_invoice_dedup` (
  `id`            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_id`    INT UNSIGNED NOT NULL DEFAULT 0,
  `invoice_code`  VARCHAR(32) NOT NULL DEFAULT '' COMMENT '发票代码',
  `invoice_no`    VARCHAR(32) NOT NULL DEFAULT '' COMMENT '发票号码',
  `amount`        DECIMAL(14,2) NOT NULL DEFAULT 0,
  `ticket_id`     INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '关联 oa_ticket.id',
  `invoice_id`    INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '关联 oa_invoice.id',
  `create_time`   INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_code_no_company` (`company_id`, `invoice_code`, `invoice_no`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='发票代码+号码去重索引';
```

### 3.3 菜单节点

```sql
-- 权限节点
INSERT INTO oa_admin_rule (pid, title, src, icon, status) VALUES
(0, 'AI能力-OCR',      'home/api/ai_ocr',      '', 1),
(0, 'AI能力-抽取',     'home/api/ai_extract',  '', 1);

-- 分配给"财务"和"管理员"两个角色组（按你实际 group id 调整）
UPDATE oa_admin_group SET rules = CONCAT(rules, ',<新id1>,<新id2>') WHERE id IN (1, 2);
```

---

## 四、核心类设计

### 4.1 `app\ai\service\OcrService`

```php
namespace app\ai\service;

class OcrService
{
    private $driver;  // AliyunOcrDriver | TencentOcrDriver

    public function __construct()
    {
        $cfg = config('ai.ocr');
        $this->driver = $this->resolveDriver($cfg['driver'], $cfg[$cfg['driver']]);
    }

    /**
     * 增值税发票识别
     * @param  string $filePath 绝对路径
     * @return array {
     *   invoice_code:    string,
     *   invoice_no:      string,
     *   invoice_date:    string (YYYY-MM-DD),
     *   total_amount:    float,
     *   tax_amount:      float,
     *   pretax_amount:   float,
     *   buyer_name:      string,
     *   buyer_tax_id:    string,
     *   seller_name:     string,
     *   seller_tax_id:   string,
     *   raw:             array  // 原始响应，debug 用
     * }
     * @throws AiException
     */
    public function recognizeInvoice(string $filePath): array;

    /**
     * 通用 OCR（用于合同 PDF 转文本的兜底）
     */
    public function recognizeText(string $filePath): string;
}
```

### 4.2 `app\ai\service\LlmService`

```php
namespace app\ai\service;

class LlmService
{
    private $driver;  // QwenLlmDriver | GlmLlmDriver

    /**
     * 向 LLM 发一条 prompt 并期望 JSON 返回
     * @param string $systemPrompt  系统提示词
     * @param string $userInput     用户输入（合同正文）
     * @param array  $schema        期望的 JSON Schema（用于校验返回格式）
     * @return array   解析后的 JSON
     * @throws AiException
     */
    public function chatJson(string $systemPrompt, string $userInput, array $schema = []): array;
}
```

### 4.3 `app\ai\service\PromptLibrary`

集中管理 Prompt 模板，便于版本控制和 A/B 对比：

```php
namespace app\ai\service;

class PromptLibrary
{
    public static function contractExtract(): string
    {
        return <<<PROMPT
你是一个专业的合同审阅助手。请从下面的中文合同文本中抽取以下字段，以标准 JSON 返回：

必填字段：
- contract_name: 合同名称（string）
- contract_code: 合同编号（string，找不到返回 null）
- party_a_name: 甲方（发包方）名称
- party_a_credit_code: 甲方统一社会信用代码（18 位）
- party_b_name: 乙方（承包方）名称
- party_b_credit_code: 乙方统一社会信用代码
- total_amount: 合同总金额（float，含税，单位：元）
- tax_rate: 税率（float，如 0.13 表示 13%）
- sign_date: 签订日期（YYYY-MM-DD）
- start_date: 履行开始日期
- end_date: 履行结束日期
- payment_terms: 付款方式摘要（string，不超过 200 字）

规则：
1. 所有找不到的字段返回 null，不要编造
2. 金额必须换算成"元"，不要"万元"
3. 日期严格 YYYY-MM-DD 格式
4. 只返回 JSON，不要任何解释性文字

合同正文：
PROMPT;
    }

    public static function contractExtractSchema(): array
    {
        return [
            'contract_name' => 'string',
            'total_amount'  => 'float',
            'sign_date'     => 'date',
            // ...
        ];
    }
}
```

### 4.4 `app\ai\service\InvoiceVerifier`

```php
namespace app\ai\service;

use think\facade\Db;

class InvoiceVerifier
{
    /**
     * 发票字段核验
     * @return array {valid:bool, errors:string[], warnings:string[]}
     */
    public function verify(array $invoiceData, int $companyId): array
    {
        $errors = [];
        $warnings = [];

        // 1. 税号格式
        if (!preg_match('/^[0-9A-Z]{15,20}$/', $invoiceData['seller_tax_id'] ?? '')) {
            $errors[] = '销方税号格式不正确';
        }

        // 2. 金额合理性
        $total = (float) ($invoiceData['total_amount'] ?? 0);
        $tax = (float) ($invoiceData['tax_amount'] ?? 0);
        $pretax = (float) ($invoiceData['pretax_amount'] ?? 0);
        if ($total > 0 && abs($total - $tax - $pretax) > 0.05) {
            $warnings[] = "金额关系不对：税额 + 不含税金额 ≠ 总额";
        }

        // 3. 查重
        $dup = Db::name('InvoiceDedup')
            ->where('company_id', $companyId)
            ->where('invoice_code', $invoiceData['invoice_code'] ?? '')
            ->where('invoice_no', $invoiceData['invoice_no'] ?? '')
            ->find();
        if ($dup) {
            $errors[] = "该发票已在本公司入账过（关联单ID={$dup['ticket_id']}）";
        }

        return [
            'valid'    => empty($errors),
            'errors'   => $errors,
            'warnings' => $warnings,
        ];
    }

    /**
     * 登记到查重表（在发票保存成功后调用）
     */
    public function register(array $invoiceData, int $companyId, int $ticketId): void { /* ... */ }
}
```

### 4.5 Controller：`app\ai\controller\Ocr`

```php
namespace app\ai\controller;

use app\base\BaseController;
use app\ai\service\OcrService;
use app\ai\service\InvoiceVerifier;

class Ocr extends BaseController
{
    /**
     * 增值税发票识别
     * POST /home/ai/ocr/invoice
     * @param file_id int 已上传附件 ID
     */
    public function invoice()
    {
        if (!$this->hasRule('home/api/ai_ocr')) {
            return to_assign(403, '无权使用 AI OCR 能力');
        }

        $fileId = (int) get_params('file_id');
        $file = Db::name('File')->where('id', $fileId)->find();
        if (!$file) return to_assign(1, '附件不存在');

        $startTime = microtime(true);
        try {
            $ocr = new OcrService();
            $data = $ocr->recognizeInvoice(public_path() . $file['filepath']);

            $verifier = new InvoiceVerifier();
            $verifyResult = $verifier->verify($data, $this->company_id);

            // 写审计日志
            $this->logCall('invoice', $fileId, $startTime, 0, '');

            return to_assign(0, '识别成功', [
                'data' => $data,
                'verify' => $verifyResult,
            ]);
        } catch (\Throwable $e) {
            $this->logCall('invoice', $fileId, $startTime, 1, $e->getMessage());
            return to_assign(1, 'AI 识别失败：' . $e->getMessage());
        }
    }

    private function logCall(string $scene, int $fileId, float $startTime, int $status, string $err): void
    {
        Db::name('AiCallLog')->insert([
            'admin_id'    => $this->uid,
            'company_id'  => $this->company_id,
            'scene'       => $scene,
            'driver'      => config('ai.ocr.driver'),
            'file_id'     => $fileId,
            'latency_ms'  => (int) ((microtime(true) - $startTime) * 1000),
            'status'      => $status,
            'error_msg'   => mb_substr($err, 0, 500),
            'create_time' => time(),
        ]);
    }
}
```

### 4.6 Controller：`app\ai\controller\Extract`

```php
namespace app\ai\controller;

class Extract extends BaseController
{
    /**
     * 合同要素抽取
     * POST /home/ai/extract/contract
     * @param file_id int  合同附件 ID
     */
    public function contract()
    {
        if (!$this->hasRule('home/api/ai_extract')) return to_assign(403, '无权限');

        $fileId = (int) get_params('file_id');
        $file = Db::name('File')->where('id', $fileId)->find();
        if (!$file) return to_assign(1, '附件不存在');

        try {
            $ocr = new OcrService();
            $text = $ocr->recognizeText(public_path() . $file['filepath']);

            if (mb_strlen($text) < 50) {
                return to_assign(1, '合同文字提取失败，请检查文件是否为扫描件或加密PDF');
            }
            if (mb_strlen($text) > 30000) {
                $text = mb_substr($text, 0, 30000);  // 截断避免 token 超限
            }

            $llm = new LlmService();
            $data = $llm->chatJson(
                PromptLibrary::contractExtract(),
                $text,
                PromptLibrary::contractExtractSchema()
            );

            return to_assign(0, '抽取成功', ['data' => $data, 'truncated' => mb_strlen($text) >= 30000]);
        } catch (\Throwable $e) {
            return to_assign(1, '抽取失败：' . $e->getMessage());
        }
    }
}
```

---

## 五、前端改动

### 5.1 发票识别按钮

**位置**：`@app\finance\view\ticket\add.html`（和 `@app\finance\view\invoice\add.html`）

**线框示意**：

```
┌─────────────────────────────────────────────────┐
│  [附件上传区]                                     │
│  ┌──────────────────────────────────────────┐   │
│  │ 📎 发票1.jpg                              │   │
│  │ 📎 发票2.pdf           [🪄 AI 智能识别]   │   │  ← 新增按钮
│  └──────────────────────────────────────────┘   │
│                                                   │
│  发票代码：[______] ✨AI 建议：0123456789         │  ← 识别后显示
│  发票号码：[______] ✨AI 建议：00012345            │
│  开票日期：[____]   ✨AI 建议：2024-03-15         │
│  不含税额：[____]   ✨AI 建议：1000.00             │
│  税      额：[____]   ✨AI 建议：130.00            │
│  价税合计：[____]   ✨AI 建议：1130.00             │
│                                                   │
│  ⚠️ 警告：该发票代码+号码 3 天前已在本公司入账   │  ← 查重提示
│     (关联收票单：TK-20240312-001)                │
└─────────────────────────────────────────────────┘
```

### 5.2 交互脚本

```javascript
// 点击 AI 识别按钮
form.on('click(ai-ocr-invoice)', function(){
    var fileId = $('.uploaded-file').data('id');
    if (!fileId) return layer.msg('请先上传发票附件');

    layer.load(2);
    $.post('/home/ai/ocr/invoice', {file_id: fileId}, function(res){
        layer.closeAll('loading');
        if (res.code !== 0) return layer.msg(res.msg);

        var d = res.data.data;
        $('#invoice_code').val(d.invoice_code);
        $('#invoice_no').val(d.invoice_no);
        $('#invoice_date').val(d.invoice_date);
        $('#total_amount').val(d.total_amount);
        // ... 其他字段

        // 显示"AI 建议"tag
        $('#invoice_code').siblings('.ai-hint').text('✨AI 建议：' + d.invoice_code);

        // 显示验证警告
        if (res.data.verify.errors.length) {
            layer.alert(res.data.verify.errors.join('\n'), {icon: 2});
        }
        if (res.data.verify.warnings.length) {
            layer.msg(res.data.verify.warnings.join('<br>'), {icon: 0, time: 5000});
        }
    });
});
```

### 5.3 合同识别按钮

**位置**：`@app\contract\view\contract\add_wizard.html`（和 Purchase / Subcontract / Other）

同样在附件上传区旁加 `[🪄 AI 抽取要素]` 按钮，流程相同。

---

## 六、路由

```php
// route/app.php（或对应路由文件）新增
Route::group('home/ai', function () {
    Route::post('ocr/invoice',      'ai/Ocr/invoice');
    Route::post('ocr/text',         'ai/Ocr/text');
    Route::post('extract/contract', 'ai/Extract/contract');
})->middleware([\app\middleware\CheckAuth::class]);
```

---

## 七、配置文件

### 7.1 `config/ai.php`

```php
return [
    'enabled' => env('AI_ENABLED', false),

    'ocr' => [
        'driver' => env('AI_OCR_DRIVER', 'aliyun'),
        'aliyun' => [
            'access_key_id'     => env('ALIYUN_AK', ''),
            'access_key_secret' => env('ALIYUN_SK', ''),
            'region'            => 'cn-shanghai',
            'timeout'           => 30,
        ],
        'tencent' => [
            'secret_id'         => env('TENCENT_SECRET_ID', ''),
            'secret_key'        => env('TENCENT_SECRET_KEY', ''),
            'region'            => 'ap-guangzhou',
        ],
    ],

    'llm' => [
        'driver' => env('AI_LLM_DRIVER', 'qwen'),
        'qwen' => [
            'api_key' => env('QWEN_API_KEY', ''),
            'model'   => env('QWEN_MODEL', 'qwen-turbo'),
            'timeout' => 60,
        ],
        'glm' => [
            'api_key' => env('GLM_API_KEY', ''),
            'model'   => 'glm-4-flash',
        ],
    ],

    'limits' => [
        'max_file_size_mb'    => 10,   // 附件大小上限
        'max_contract_chars'  => 30000, // 合同抽取字符上限
        'daily_call_limit'    => 500,  // 单用户每日调用上限（防滥用）
    ],
];
```

### 7.2 `.env` 新增

```
AI_ENABLED=true
AI_OCR_DRIVER=aliyun
AI_LLM_DRIVER=qwen

ALIYUN_AK=<你的 AccessKey ID>
ALIYUN_SK=<你的 AccessKey Secret>
QWEN_API_KEY=<通义千问 API Key>
QWEN_MODEL=qwen-turbo
```

---

## 八、Composer 依赖

```bash
composer require alibabacloud/ocr-20191230
composer require guzzlehttp/guzzle:^7.0   # 通义千问走 HTTP
```

---

## 九、测试策略

### 9.1 单元测试（PHPUnit）
- `OcrServiceTest`：mock 驱动层，验证返回格式
- `InvoiceVerifierTest`：各种字段组合下的核验结果
- `PromptLibraryTest`：快照测试，防止 Prompt 被误改

### 9.2 集成测试
- 准备 10 张不同格式的增值税发票（专票/普票/电子票），人工校对 OCR 准确率
- 准备 5 份合同（承包/采购/分包/其他），评估 LLM 抽取正确率

### 9.3 准确率目标（MVP 阶段）
- 发票字段识别：≥ 95%（关键字段：金额、号码、税号）
- 合同要素抽取：≥ 80%（甲乙方、金额、日期）

---

## 十、安全与合规

| 风险点 | 应对 |
|--------|------|
| AK/SK 泄露 | 放 .env，不入 git；生产走 docker secret |
| 上传恶意文件 | 校验 MIME + 后缀 + magic number；限制 10MB |
| 接口被刷 | 每用户每日 500 次调用上限，超限阻断 |
| 合同数据外泄 | 所有 API 走 HTTPS；云厂商选境内节点；日志仅记 hash 不记正文 |
| AI 幻觉 | 输出带"AI 建议"tag，禁止静默入库；金额字段二次输入 |

---

## 十一、发布计划

### Sprint 1（3 天）— 发票 MVP
| 天 | 任务 |
|----|------|
| Day 1 | 数据库迁移、ai 模块骨架、配置中心 |
| Day 2 | 阿里云 OCR 驱动、InvoiceVerifier、日志 |
| Day 3 | 前端按钮集成、查重提示、联调 |

### Sprint 2（4-5 天）— 合同抽取
| 天 | 任务 |
|----|------|
| Day 1 | 通义千问驱动、PromptLibrary |
| Day 2 | Extract Controller、合同 PDF→文本兜底 |
| Day 3 | 4 个合同模块的前端集成（承包/采购/分包/其他） |
| Day 4 | Prompt 迭代（以实际合同样本校准） |
| Day 5 | 端到端测试 + 文档 |

### Sprint 3（可选）— 进阶
- 附件版本比对（V1 vs V2 差异高亮）
- AI 月度汇总报告

---

## 十二、开放问题（待决策）

1. **私有化部署评估**：若合同数据敏感等级高，Sprint 2 是否直接走本地 Qwen-14B？（需要 1 张 24GB 显卡，预算约 1.5 万）
2. **发票签名验签**：是否对接全国增值税发票查验平台做真伪核验？（免费，但调用有频率限制）
3. **Prompt 本地化**：是否按行业（建筑/IT/商贸）做不同 Prompt 模板？
4. **审批流中的 AI**：合同审批人是否能看到 AI 抽取的"风险提示"？（需要额外 Sprint 3 工作量）

---

## 附录 A：阿里云 OCR 发票识别 API 样例

```
POST https://ocr-api.cn-shanghai.aliyuncs.com/
Action=RecognizeInvoice
&Body=<base64 文件>
&Format=JSON

返回：
{
  "Data": {
    "Summary": {
      "InvoiceCode": "031001500111",
      "InvoiceNumber": "12345678",
      "InvoiceDate": "2024-03-15",
      "TotalAmount": "1130.00",
      "InvoiceTax": "130.00",
      "WithoutTaxAmount": "1000.00",
      "PayerName": "某某公司",
      "PayerRegisterNo": "91310000MA1K4R5G7X",
      "PayeeName": "XX服务商",
      "PayeeRegisterNo": "91110000MA00ABCDEF"
    }
  }
}
```

## 附录 B：通义千问 chat 样例

```
POST https://dashscope.aliyuncs.com/api/v1/services/aigc/text-generation/generation
Headers:
  Authorization: Bearer <API_KEY>
  Content-Type: application/json

Body:
{
  "model": "qwen-turbo",
  "input": {
    "messages": [
      {"role": "system", "content": "<PromptLibrary::contractExtract()>"},
      {"role": "user",   "content": "<合同正文，经 OCR 提取>"}
    ]
  },
  "parameters": {
    "result_format": "message",
    "response_format": {"type": "json_object"}
  }
}
```
