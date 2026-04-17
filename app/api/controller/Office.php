<?php
/**
+-----------------------------------------------------------------------------------------------
* GouGuOPEN [ 左手研发，右手开源，未来可期！]
+-----------------------------------------------------------------------------------------------
* @Copyright (c) 2021~2024 http://www.gouguoa.com All rights reserved.
+-----------------------------------------------------------------------------------------------
* @Licensed 勾股OA，开源且可免费使用，但并不是自由软件，未经授权许可不能去除勾股OA的相关版权信息
+-----------------------------------------------------------------------------------------------
* @Author 勾股工作室 <hdm58@qq.com>
+-----------------------------------------------------------------------------------------------
*/
declare (strict_types = 1);
namespace app\api\controller;

use app\api\BaseController;
use think\facade\Db;
use think\facade\View;
use Firebase\JWT\JWT;


class Office extends BaseController
{	
    protected function buildPublicUrl(string $path): string
    {
		// 使用相对路径，避免 Docker 环境下的域名/端口识别问题
		return '/' . ltrim(str_replace('\\', '/', $path), '/');
    }

    protected function buildAbsolutePath(string $path): string
    {
		return app()->getRootPath() . 'public' . DIRECTORY_SEPARATOR . ltrim(str_replace('/', DIRECTORY_SEPARATOR, $path), DIRECTORY_SEPARATOR);
    }

    protected function isOfficeExt(string $ext): bool
    {
		return in_array($ext, ['doc','docx','docm','dot','dotx','wps','wpt','rtf','txt','xls','xlsx','xlsm','xlsb','xlt','xltx','csv','et','ett','ods','ots','ppt','pptx','pptm','pps','ppsx','pot','potx','dps','dpt','odp'], true);
    }

    protected function convertToPdf(array $file): string
    {
		$sourcePath = $this->buildAbsolutePath($file['filepath']);
		if (!is_file($sourcePath)) {
			\think\facade\Log::error('Office convertToPdf: Source file not found: ' . $sourcePath);
			return '';
		}
		if (!function_exists('curl_init')) {
			\think\facade\Log::error('Office convertToPdf: curl_init not found');
			return '';
		}
		$previewDir = app()->getRootPath() . 'public' . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'office_preview';
		if (!is_dir($previewDir)) {
			@mkdir($previewDir, 0777, true);
		}
		$hash = md5(($file['id'] ?? 0) . '|' . ($file['filepath'] ?? '') . '|' . ($file['update_time'] ?? 0) . '|' . ($file['name'] ?? ''));
		$previewName = ($file['id'] ?? 0) . '_' . $hash . '.pdf';
		$previewPath = $previewDir . DIRECTORY_SEPARATOR . $previewName;
		if (is_file($previewPath) && filesize($previewPath) > 0) {
			return '/storage/office_preview/' . $previewName;
		}
		$gotenbergUrl = rtrim((string)(getenv('GOTENBERG_URL') ?: 'http://gotenberg:3000'), '/');
		$mime = function_exists('mime_content_type') ? (mime_content_type($sourcePath) ?: 'application/octet-stream') : 'application/octet-stream';
		$ch = curl_init($gotenbergUrl . '/forms/libreoffice/convert');
		curl_setopt_array($ch, [
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_POST => true,
			CURLOPT_POSTFIELDS => [
				'files' => new \CURLFile($sourcePath, $mime, basename($sourcePath)),
			],
			CURLOPT_CONNECTTIMEOUT => 5,
			CURLOPT_TIMEOUT => 120,
		]);
		$response = curl_exec($ch);
		$status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
		$error = curl_error($ch);
		curl_close($ch);
		if ($response === false || $error !== '' || $status < 200 || $status >= 300) {
			\think\facade\Log::error('Office convertToPdf: Gotenberg conversion failed. Status: ' . $status . ', Error: ' . $error . ', URL: ' . $gotenbergUrl);
			return '';
		}
		file_put_contents($previewPath, $response);
		if (!is_file($previewPath) || filesize($previewPath) === 0) {
			\think\facade\Log::error('Office convertToPdf: Failed to write preview file: ' . $previewPath);
			return '';
		}
		return '/storage/office_preview/' . $previewName;
    }

    public function view($id=0,$mode='edit')
    {
		$file = Db::name('File')->where('id',$id)->find();
		if(empty($file)){
			return view('../../base/view/common/filetemplate');
		}
		$path = $file['filepath'];
		$title = $file['name'];
		$extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
		$downloadUrl = $this->buildPublicUrl($path);
		
		// PDF 文件直接预览
		if ($extension === 'pdf') {
			return View::fetch('office/pdf_preview', ['url' => $downloadUrl, 'download_url' => $downloadUrl, 'preview_type' => 'pdf', 'file_name' => $title]);
		}
		
		// 图片文件直接预览
		if (in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true)) {
			return View::fetch('office/pdf_preview', ['url' => $downloadUrl, 'download_url' => $downloadUrl, 'preview_type' => 'pdf', 'file_name' => $title]);
		}

		if ($this->isOfficeExt($extension)) {
			$pdfPath = $this->convertToPdf($file);
			if ($pdfPath !== '') {
				$previewUrl = $this->buildPublicUrl($pdfPath);
				return View::fetch('office/pdf_preview', ['url' => $previewUrl, 'download_url' => $downloadUrl, 'preview_type' => 'pdf', 'file_name' => $title]);
			}
		}
		$office_config = get_system_config('other');
		if(empty($office_config['onlyoffice'])){
			return View::fetch('office/pdf_preview',['url'=>$downloadUrl,'download_url'=>$downloadUrl,'preview_type'=>'download','file_name'=>$title]);
		}
		$office_config['token'] = $office_config['onlyoffice_token'] ?? 'secret_8JFhzy';
		$key = "key".$file['audit_time']."T".$id;
		$domain = request()->host();
		$url = $this->buildPublicUrl($path);
		$callbackUrl = request()->getScheme() . '://' . $domain . "/office.php";
		$admin = Db::name('Admin')->where('id',$this->uid)->find();		
		$config = [
			"document" => [
				"url" => $url,
				"key" => $key,
				"permissions" => [
					"chat"=> true,
					"comment"=> true,
					"copy"=> true,
					"deleteCommentAuthorOnly"=> false,
					"download"=> true,
					"edit"=> false,
					"editCommentAuthorOnly"=> false,
					"fillForms"=> false,
					"modifyContentControl"=> false,
					"modifyFilter"=> false,
					"print"=>true,
					"protect"=> false,
					"review"=> false
				]
			],
			"editorConfig"=>[
				"mode" => 'view',
				"forcesave"=>false,
				"lang"=>"zh-CN",
				"createUrl" => '',
				"customization"=>[
					"autosave"=>false,
					"comments"=>false,
					"help"=>false
				],
				"user" => [ 
					"id" => $admin['id'],
					"name" => $admin['name']
				],
				"callbackUrl"=>$callbackUrl
			]
		];
		$token = JWT::encode($config, $office_config['token'], 'HS256'); //输出Token  默认'HS256'
		return View::fetch('office/view',['token'=>$token,'key'=>$key,'office'=>$office_config,'mode'=>$mode,'domain'=>$domain,'url'=>$url,'title'=>$title,'callbackUrl'=>$callbackUrl,'admin'=>$admin]);    
    }
	
    public function officeapps($id=0,$mode='edit')
    {
        return $this->view($id, 'view');
    }
}
