<?php 

// The one place the code exists in the clear. Whoever delivers it - email today,
// something else later - listens for this and nothing else has to know how.
class VerificationCodeIssuedHook{

    public int $userId = 0;
    public string $name = '';
    public string $phone = '';
    public string $purpose = '';
    public string $code = '';
    public string $expiresAt = '';

    function __construct(int $userId, string $name, string $phone, string $purpose, string $code, string $expiresAt){
        $this->userId = $userId;
        $this->name = $name;
        $this->phone = $phone;
        $this->purpose = $purpose;
        $this->code = $code;
        $this->expiresAt = $expiresAt;
    }
}
