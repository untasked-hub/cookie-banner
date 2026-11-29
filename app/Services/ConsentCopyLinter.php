<?php

namespace App\Services;

use App\Models\CookieSite;

class ConsentCopyLinter
{
    public static function report(CookieSite $site): array
    {
        $checks = self::audit($site);

        return [
            'ok' => ! in_array('fail', array_column($checks, 'status'), true),
            'checks' => $checks,
        ];
    }

    /** @return list<array{key: string, label: string, status: 'pass'|'warn'|'fail', detail: string, fix: ?string}> */
    public static function audit(CookieSite $site): array
    {
        $heading = self::normalize($site->heading);
        $message = self::normalize($site->message);
        $accept = self::normalize($site->accept_all_label);
        $reject = self::normalize($site->reject_all_label);
        $customizeShown = $site->compliance_mode !== 'notice_only';
        $rejectShown = $customizeShown && $site->show_reject_all;
        $policy = self::normalize($site->privacy_policy_url);
        $validPolicy = filter_var($policy, FILTER_VALIDATE_URL) && preg_match('~^https?://~i', $policy);
        $jargon = preg_match('/\b(GDPR|ePrivacy|CCPA|TCF|IAB|legitimate interest|pseudonymous|identifiers)\b/iu',
            "{$heading} {$message}", $terms);
        $pushy = preg_match('/accept all now|accept and continue|got it, accept|sure/i', $accept)
            || stripos($reject, 'only if you') !== false;

        return [
            self::heading($heading),
            self::message($message),
            preg_match('/^[\p{P}\s]*(?:ok|okay|yes|got it)[\p{P}\s]*$/iu', $accept)
                ? self::result('accept_all_label', 'Accept button label', 'warn', 'The label does not say what the visitor is accepting.', 'Use “Accept all cookies” or name what the visitor is accepting.')
                : self::requiredText('accept_all_label', 'Accept button label', $accept, 'Use “Accept all cookies” or name what the visitor is accepting.'),
            self::rejectLabel($rejectShown, $reject, $accept),
            $customizeShown
                ? self::requiredText('customize_label', 'Customize button label', $site->customize_label, 'Set the label to “Customize cookie preferences”.')
                : self::result('customize_label', 'Customize button label', 'pass', 'The customize button is hidden in notice-only mode.'),
            self::requiredText('save_preferences_label', 'Save preferences label', $site->save_preferences_label, 'Set the label to “Save preferences”.'),
            self::result('privacy_policy_url', 'Privacy policy URL', $validPolicy ? 'pass' : 'warn',
                match (true) {
                    $validPolicy => 'A valid HTTP or HTTPS URL is configured.',
                    $policy === '' => 'No privacy policy URL is configured.',
                    default => 'The privacy policy URL is invalid.',
                }, 'Enter an absolute HTTP or HTTPS URL for your privacy policy.'),
            self::result('jargon', 'Plain language', $jargon ? 'warn' : 'pass',
                $jargon ? "The banner uses jargon: “{$terms[0]}”." : 'The heading and message avoid common consent jargon.',
                'Say it in plain words a visitor would use — e.g. “we remember your choice”.'),
            self::result('dark_pattern', 'Neutral choices', $pushy ? 'warn' : 'pass',
                $pushy ? 'An action label uses pushy or conditional language.' : 'The action labels avoid pushy or conditional language.',
                'Make acceptance and rejection read as equally calm, neutral choices.'),
            self::readability($message),
        ];
    }

    private static function heading(string $heading): array
    {
        if ($heading === '') {
            return self::requiredText('heading', 'Banner heading', $heading, 'Add a short heading such as “Cookie preferences”.');
        }

        $tooLong = mb_strlen($heading) > 80;
        $allCaps = $heading === mb_strtoupper($heading) && $heading !== mb_strtolower($heading);

        return self::result('heading', 'Banner heading', $tooLong || $allCaps ? 'warn' : 'pass',
            match (true) {
                $tooLong => 'The heading is longer than 80 characters.',
                $allCaps => 'The heading is written in all caps.',
                default => 'The heading is short and uses readable capitalization.',
            }, 'Use a heading of 80 characters or fewer in sentence case, such as “Cookie preferences”.');
    }

    private static function message(string $message): array
    {
        $fix = 'Explain what the cookies do, for example “We use cookies to remember your choices and measure site visits.”';
        if ($message === '') {
            return self::requiredText('message', 'Banner message', $message, $fix);
        }

        $vague = preg_match('/\bwe use cookies\b/iu', $message)
            && ! preg_match('/\bwe use cookies\b[^.!?]*?\b(?:to|for)\s+\p{L}|\bcookies\s+(?:help|let|allow|remember|keep|measure|store)\b/iu', $message);
        $tooShort = mb_strlen($message) < 30;

        return self::result('message', 'Banner message', $vague || $tooShort ? 'warn' : 'pass',
            match (true) {
                $vague => 'The message says the site uses cookies without explaining their purpose.',
                $tooShort => 'The message is shorter than 30 characters.',
                default => 'The message is long enough to explain cookie use.',
            }, $fix);
    }

    private static function rejectLabel(bool $shown, string $reject, string $accept): array
    {
        if (! $shown) {
            return self::result('reject_all_label', 'Reject button label', 'pass', 'The reject button is hidden for this mode/setting.');
        }

        $fix = 'Use a short, specific label such as “Reject optional cookies”.';
        $tooLong = mb_strlen($reject) > mb_strlen($accept) + 20;
        $vague = preg_match('/^[\p{P}\s]*(?:no|nope)[\p{P}\s]*$/iu', $reject);
        if ($tooLong || $vague) {
            return self::result('reject_all_label', 'Reject button label', 'warn',
                $tooLong ? 'The reject label is more than 20 characters longer than the accept label.' : 'The label does not say what the visitor is rejecting.',
                $fix);
        }

        return self::requiredText('reject_all_label', 'Reject button label', $reject, $fix);
    }

    private static function readability(string $message): array
    {
        if ($message === '') {
            return self::result('readability', 'Sentence length', 'pass', 'Not applicable; message is empty.');
        }

        $sentences = preg_split('/[.!?]+/u', $message, -1, PREG_SPLIT_NO_EMPTY);
        $counts = [];
        foreach ($sentences as $sentence) {
            $count = preg_match_all('/[\p{L}\p{N}][\p{L}\p{N}\p{M}]*(?:[’\x27-][\p{L}\p{N}\p{M}]+)*/u', $sentence);
            if ($count > 0) {
                $counts[] = $count;
            }
        }
        $average = $counts === [] ? 0 : array_sum($counts) / count($counts);

        return self::result('readability', 'Sentence length', $average > 25 ? 'warn' : 'pass',
            sprintf('The message averages %.1F words per sentence. Aim for 25 or fewer.', $average),
            'Split long sentences into shorter ones and give each sentence one main idea.');
    }

    private static function normalize(?string $text): string
    {
        return trim(preg_replace('/\s+/u', ' ', (string) $text));
    }

    private static function requiredText(string $key, string $label, ?string $text, string $fix): array
    {
        $present = self::normalize($text) !== '';

        return self::result($key, $label, $present ? 'pass' : 'fail',
            $present ? "{$label} is set." : "{$label} is empty.", $fix);
    }

    private static function result(string $key, string $label, string $status, string $detail, ?string $fix = null): array
    {
        $fix = $status === 'pass' ? null : $fix;

        return compact('key', 'label', 'status', 'detail', 'fix');
    }
}
