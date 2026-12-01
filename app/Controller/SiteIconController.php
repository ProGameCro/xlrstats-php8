<?php
/**
 * Favicon / app icons from the text logo: /site-icon/<size>.png (see Lib/SiteIcon.php)
 */
App::uses('Controller', 'Controller');
App::uses('SiteIcon', 'Lib');

class SiteIconController extends Controller {

	public $uses = array();

	public $autoRender = false;

/**
 * @param string $file e.g. 32.png
 * @return CakeResponse
 */
	public function png($file = null) {
		$size = (int)preg_replace('/\.png$/', '', (string)$file);
		$png = SiteIcon::png($size);
		if ($png === null) {
			throw new NotFoundException();
		}
		$this->response->type('png');
		$this->response->header('X-Content-Type-Options', 'nosniff');
		$this->response->cache('-1 minute', '+30 days');
		$this->response->body($png);
		return $this->response;
	}
}
