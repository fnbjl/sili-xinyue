<?php

namespace qfmail;

/**
 * 轻量 SMTP 发信类
 * 不依赖第三方组件，支持 465(SSL) / 587(STARTTLS) 两种常见模式
 */
class QfMail
{
    protected $host;
    protected $port;
    protected $user;
    protected $pass;
    protected $secure;
    protected $fromName;
    protected $timeout = 20;
    protected $socket;

    public function __construct(array $config = [])
    {
        $this->host     = isset($config['host']) ? trim($config['host']) : '';
        $this->port     = isset($config['port']) ? intval($config['port']) : 465;
        $this->user     = isset($config['user']) ? trim($config['user']) : '';
        $this->pass     = isset($config['pass']) ? trim($config['pass']) : '';
        $this->secure   = strtolower(isset($config['secure']) ? trim($config['secure']) : 'ssl');
        $this->fromName = isset($config['from_name']) && $config['from_name'] !== '' ? $config['from_name'] : '网盘搜索';
        if ($this->port <= 0) {
            $this->port = $this->secure === 'tls' ? 587 : 465;
        }
    }

    /**
     * 发送邮件
     *
     * @param string|array $to      收件人，多个用数组
     * @param string       $subject 主题
     * @param string       $html    正文（HTML）
     * @return bool
     */
    public function send($to, $subject, $html)
    {
        $to = is_array($to) ? $to : explode(',', (string) $to);
        $to = array_values(array_filter(array_map('trim', $to)));
        if (empty($to)) {
            return false;
        }
        try {
            $this->connect();
            $this->ehlo();
            if ($this->secure === 'tls') {
                $this->cmd('STARTTLS', 220);
                if (!stream_socket_enable_crypto($this->socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    throw new \Exception('STARTTLS 加密协商失败');
                }
                $this->ehlo();
            }
            $this->cmd('AUTH LOGIN', 334);
            $this->cmd(base64_encode($this->user), 334);
            $this->cmd(base64_encode($this->pass), 235);

            $this->cmd('MAIL FROM:<' . $this->user . '>', 250);
            foreach ($to as $one) {
                $this->cmd('RCPT TO:<' . $one . '>', 250);
            }
            $this->cmd('DATA', 354);

            $data = $this->buildData($to, $subject, $html);
            fwrite($this->socket, $data . "\r\n.\r\n");
            $this->cmd(null, 250);
            $this->cmd('QUIT', 221);
            $this->close();
            return true;
        } catch (\Throwable $e) {
            $this->close();
            $this->logError($e->getMessage());
            return false;
        }
    }

    protected function buildData(array $to, $subject, $html)
    {
        $headers   = [];
        $headers[] = 'Date: ' . date('r');
        $headers[] = 'From: =?UTF-8?B?' . base64_encode($this->fromName) . '?= <' . $this->user . '>';
        $headers[] = 'To: ' . implode(', ', $to);
        $headers[] = 'Subject: =?UTF-8?B?' . base64_encode($subject) . '?=';
        $headers[] = 'Message-ID: <' . md5(uniqid((string) mt_rand(), true)) . '@' . $this->host . '>';
        $headers[] = 'MIME-Version: 1.0';
        $headers[] = 'Content-Type: text/html; charset=UTF-8';
        $headers[] = 'Content-Transfer-Encoding: base64';
        $body      = rtrim(chunk_split(base64_encode($html), 76, "\r\n"));
        return implode("\r\n", $headers) . "\r\n\r\n" . $body;
    }

    protected function connect()
    {
        $remote = ($this->secure === 'ssl' ? 'ssl://' : 'tcp://') . $this->host . ':' . $this->port;
        $context = stream_context_create([
            'ssl' => [
                'verify_peer'       => false,
                'verify_peer_name'  => false,
                'allow_self_signed' => true,
            ],
        ]);
        $errno  = 0;
        $errstr = '';
        $socket = @stream_socket_client($remote, $errno, $errstr, $this->timeout, STREAM_CLIENT_CONNECT, $context);
        if (!$socket) {
            throw new \Exception('连接 SMTP 服务器失败：' . $errstr . '(' . $errno . ')');
        }
        $this->socket = $socket;
        stream_set_timeout($this->socket, $this->timeout);
        $this->read(220);
    }

    protected function ehlo()
    {
        $host = gethostname() ?: 'localhost';
        $resp = $this->cmd('EHLO ' . $host, 250);
        return $resp;
    }

    protected function cmd($cmd, $expect)
    {
        if ($cmd !== null) {
            fwrite($this->socket, $cmd . "\r\n");
        }
        return $this->read($expect);
    }

    protected function read($expect = 0)
    {
        $data = '';
        while (($line = fgets($this->socket, 1024)) !== false) {
            $data .= $line;
            if (strlen($line) < 4 || $line[3] !== '-') {
                break;
            }
        }
        if ($data === '') {
            throw new \Exception('SMTP 服务器无响应');
        }
        $code = intval(substr($data, 0, 3));
        if ($expect && $code !== $expect) {
            throw new \Exception('SMTP 返回异常：' . trim($data));
        }
        return $data;
    }

    protected function close()
    {
        if (is_resource($this->socket)) {
            @fclose($this->socket);
        }
        $this->socket = null;
    }

    protected function logError($message)
    {
        try {
            $dir = runtime_path() . 'log';
            if (!is_dir($dir)) {
                @mkdir($dir, 0755, true);
            }
            @file_put_contents($dir . '/mail_' . date('Ym') . '.log', '[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL, FILE_APPEND);
        } catch (\Throwable $e) {
        }
    }
}
