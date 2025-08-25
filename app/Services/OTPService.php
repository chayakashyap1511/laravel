<?php
namespace App\Services;

use App\Models\User;
use App\Notifications\LoginVerificationCode;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Twilio\Rest\Client;

class OTPService
{
    private const OTP_LENGTH = 6;
    private const OTP_EXPIRY = 10;
    protected $client;
    protected $from;
    protected $whatsappFrom;

    public function __construct()
    {
        $this->client       = new Client(env('TWILIO_ACCOUNT_SID'), env('TWILIO_AUTH_TOKEN'));
        $this->from         = env('TWILIO_PHONE_NUMBER');
        $this->whatsappFrom = env('TWILIO_WHATSAPP_NUMBER');
    }

    public function sendOTP(User $user): string
    {
        $otp = $this->generateOTP();
        $this->storeOTP($user->email, $otp);
        $message = "Your verification code for " . config('app.name') . " is: " . $otp . ". Do not share this code with anyone.";
        $isdCode = config('app.isdCode') ?? '+91';
        $phone   = $isdCode . $user->phone;

        if (config('app.send_sms')) {
            try {
                $this->sendSms($phone, $message, 'sms');
                Log::info("OTP sent via SMS to {$phone}");
            } catch (\Exception $e) {
                Log::error("Failed to send OTP via SMS to {$phone}. Error: " . $e->getMessage());
            }

            if (! empty($this->whatsappFrom)) {
                try {
                    $this->sendSms($phone, $message, 'whatsapp');
                    Log::info("OTP sent via WhatsApp to {$phone}");
                } catch (\Exception $e) {
                    Log::error("Failed to send OTP via WhatsApp to {$phone}. Error: " . $e->getMessage());
                }
            } else {
                Log::warning("WhatsApp sender number not set");
            }
        }

        if (config('app.send_email')) {
            $user->notify(new LoginVerificationCode($otp));
        }

        return $otp;
    }

    public function sendSms($to, $message, $channel = 'sms')
    {
        try {
            if ($channel === 'whatsapp') {
                $to   = "whatsapp:" . $to;
                $from = 'whatsapp:' . $this->whatsappFrom;
            } else {
                $from = $this->from;
            }

            return $this->client->messages->create($to, [
                'from' => $from,
                'body' => $message,
            ]);
        } catch (TwilioException $e) {
            Log::error("Twilio SMS sending failed: " . $e->getMessage());
            throw new \Exception("Failed to send SMS. Please try again.");
        }
    }

    public function verify(string $email, string $otp): bool
    {
        $cachedOTP = Cache::get($this->getCacheKey($email));
        return $cachedOTP && $cachedOTP === $otp;
    }

    private function getCacheKey(string $email): string
    {
        return "otp_" . hash('sha256', $email);
    }

    private function generateOTP(): string
    {
        try {
            return str_pad((string) random_int(0, 999999), self::OTP_LENGTH, '0', STR_PAD_LEFT);
        } catch (\Random\RandomException $e) {
            return str_pad((string) mt_rand(0, 999999), self::OTP_LENGTH, '0', STR_PAD_LEFT);
        }
    }

    private function storeOTP(string $email, string $otp): void
    {
        Cache::put(
            $this->getCacheKey($email),
            $otp,
            now()->addMinutes(self::OTP_EXPIRY)
        );
    }

    public function getExpiry(): int
    {
        return self::OTP_EXPIRY;
    }

}
