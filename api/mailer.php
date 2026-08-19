<?php
class SimpleSMTP {
    private $host;
    private $port;
    private $user;
    private $pass;
    private $socket;

    public function __construct($host, $port, $user, $pass) {
        $this->host = $host;
        $this->port = $port;
        $this->user = $user;
        $this->pass = $pass;
    }

    public function send($to, $subject, $body) {
        $host = ($this->port == 465) ? "ssl://" . $this->host : $this->host;
        $this->socket = fsockopen($host, $this->port, $errno, $errstr, 10);
        
        if (!$this->socket) {
            return false;
        }

        $this->read();
        $this->write("EHLO " . $this->host);
        $this->read();

        $this->write("AUTH LOGIN");
        $this->read();
        $this->write(base64_encode($this->user));
        $this->read();
        $this->write(base64_encode($this->pass));
        $this->read();

        $this->write("MAIL FROM:<" . $this->user . ">");
        $this->read();
        $this->write("RCPT TO:<" . $to . ">");
        $this->read();

        $this->write("DATA");
        $this->read();

        $headers = "From: AcadEx <" . $this->user . ">\r\n";
        $headers .= "To: " . $to . "\r\n";
        $headers .= "Subject: " . $subject . "\r\n";
        $headers .= "MIME-Version: 1.0\r\n";
        $headers .= "Content-Type: text/html; charset=UTF-8\r\n";

        $message = $headers . "\r\n" . $body . "\r\n.";
        
        $this->write($message);
        $this->read();

        $this->write("QUIT");
        $this->read();
        fclose($this->socket);

        return true;
    }

    private function write($data) {
        fwrite($this->socket, $data . "\r\n");
    }

    private function read() {
        $res = '';
        while (is_resource($this->socket) && !feof($this->socket)) {
            $line = fgets($this->socket, 515);
            $res .= $line;
            if (substr($line, 3, 1) == ' ') {
                break;
            }
        }
        return $res;
    }
}
?>
