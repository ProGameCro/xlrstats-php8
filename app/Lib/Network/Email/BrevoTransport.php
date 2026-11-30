<?php
/**
 * Sends e-mail through the Brevo (ex Sendinblue) transactional e-mail API over HTTPS
 * (port 443). Useful when the server can not open SMTP connections (ports 25 / 587 blocked).
 *
 * Config keys: 'apiKey' (Brevo > SMTP & API > API keys), optional 'apiUrl', 'timeout'.
 */
App::uses('AbstractTransport', 'Network/Email');

class BrevoTransport extends AbstractTransport {

/**
 * @var string
 */
	const API_URL = 'https://api.brevo.com/v3/smtp/email';

/**
 * Send mail
 *
 * @param CakeEmail $email
 * @return array headers and message, like the other transports
 * @throws SocketException
 */
	public function send(CakeEmail $email) {
		$apiKey = isset($this->_config['apiKey']) ? (string)$this->_config['apiKey'] : '';
		if ($apiKey === '') {
			throw new SocketException('Brevo: no API key set.');
		}

		$payload = array(
			'sender' => $this->_address($email->from()),
			'to' => $this->_addresses($email->to()),
			'subject' => (string)$email->subject(),
		);
		$cc = $this->_addresses($email->cc());
		if ($cc) {
			$payload['cc'] = $cc;
		}
		$bcc = $this->_addresses($email->bcc());
		if ($bcc) {
			$payload['bcc'] = $bcc;
		}
		$replyTo = $email->replyTo();
		if ($replyTo) {
			$payload['replyTo'] = $this->_address($replyTo);
		}

		$text = $email->message(CakeEmail::MESSAGE_TEXT);
		$html = $email->message(CakeEmail::MESSAGE_HTML);
		if ($html !== null && $html !== '') {
			$payload['htmlContent'] = $html;
		}
		if ($text !== null && $text !== '') {
			$payload['textContent'] = $text;
		}
		if (!isset($payload['htmlContent']) && !isset($payload['textContent'])) {
			$payload['textContent'] = implode("\n", (array)$email->message());
		}
		if (empty($payload['to'])) {
			throw new SocketException('Brevo: no recipient.');
		}

		$url = !empty($this->_config['apiUrl']) ? (string)$this->_config['apiUrl'] : self::API_URL;
		$timeout = !empty($this->_config['timeout']) ? (int)$this->_config['timeout'] : 20;
		list($status, $body) = $this->_post($url, json_encode($payload), array(
			'accept: application/json',
			'content-type: application/json',
			'api-key: ' . $apiKey,
		), $timeout);

		if ($status < 200 || $status >= 300) {
			$error = json_decode((string)$body, true);
			$message = isset($error['message']) ? $error['message'] : trim(substr((string)$body, 0, 200));
			throw new SocketException(sprintf('Brevo API error %d: %s', $status, $message !== '' ? $message : 'no response'));
		}

		return array('headers' => '', 'message' => (string)$body);
	}

/**
 * @param string $url
 * @param string $json
 * @param array $headers
 * @param int $timeout
 * @return array (http status, body)
 * @throws SocketException
 */
	protected function _post($url, $json, $headers, $timeout) {
		if (function_exists('curl_init')) {
			$ch = curl_init($url);
			curl_setopt_array($ch, array(
				CURLOPT_POST => true,
				CURLOPT_POSTFIELDS => $json,
				CURLOPT_HTTPHEADER => $headers,
				CURLOPT_RETURNTRANSFER => true,
				CURLOPT_CONNECTTIMEOUT => $timeout,
				CURLOPT_TIMEOUT => $timeout,
			));
			$body = curl_exec($ch);
			if ($body === false) {
				$error = curl_error($ch);
				curl_close($ch);
				throw new SocketException('Brevo: ' . $error);
			}
			$status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
			curl_close($ch);
			return array($status, $body);
		}

		$context = stream_context_create(array('http' => array(
			'method' => 'POST',
			'header' => implode("\r\n", $headers),
			'content' => $json,
			'timeout' => $timeout,
			'ignore_errors' => true,
		)));
		$body = @file_get_contents($url, false, $context);
		if ($body === false) {
			$error = error_get_last();
			throw new SocketException('Brevo: ' . (isset($error['message']) ? $error['message'] : 'connection failed'));
		}
		$status = 0;
		if (isset($http_response_header[0]) && preg_match('#\s(\d{3})\s#', $http_response_header[0] . ' ', $m)) {
			$status = (int)$m[1];
		}
		return array($status, $body);
	}

/**
 * array('a@b.c' => 'Name') or array('a@b.c' => 'a@b.c') -> array('email' => ..., 'name' => ...)
 *
 * @param array $address
 * @return array
 */
	protected function _address($address) {
		$list = $this->_addresses($address);
		return $list ? $list[0] : array();
	}

/**
 * @param array $addresses
 * @return array
 */
	protected function _addresses($addresses) {
		$out = array();
		foreach ((array)$addresses as $email => $name) {
			$item = array('email' => (string)$email);
			if ((string)$name !== '' && $name !== $email) {
				$item['name'] = (string)$name;
			}
			$out[] = $item;
		}
		return $out;
	}
}
