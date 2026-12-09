<?php 

class WalletQrFilter{

    public int $userId = 0;
    public string $code = '';
    public string $payload = '';
    public string $level = 'M';
    public int $scale = 6;
    public int $margin = 4;

    public function __construct(int $userId, string $code, string $payload){
        $this->userId = $userId;
        $this->code = $code;
        $this->payload = $payload;
    }

    // What a scanner ends up holding. The default names the wallet and nothing
    // else, so whoever gives the QR code a job later - a payment link, a till,
    // a loyalty scheme - decides here what the scan should lead to.
    public function setPayload(string $payload){
        $this->payload = trim($payload);
    }

    // More correction survives a crumpled printout at the cost of a denser code.
    public function setLevel(string $level){
        $this->level = strtoupper(trim($level));
    }

    public function setSize(int $scale, int $margin = -1){
        $this->scale = $scale > 0 ? $scale : $this->scale;

        if ($margin >= 0){
            $this->margin = $margin;
        }
    }
}
