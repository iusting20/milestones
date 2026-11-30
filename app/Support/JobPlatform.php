<?php

namespace App\Support;

use App\Models\JobApplication;

/** Derive a posting's apply-on platform from its link, or from an email / source when there is no host. */
class JobPlatform
{
    /**
     * Well-known job boards. A host equal to the domain, or a subdomain of it, maps to the label.
     * Everything else stays as the bare host (www. stripped).
     *
     * @var array<string, string>
     */
    public const KNOWN = [
        'indeed.com' => 'Indeed',
        'reed.co.uk' => 'Reed',
        'reed.com' => 'Reed',
        'linkedin.com' => 'LinkedIn',
        'lnkd.in' => 'LinkedIn',
        'jobserve.com' => 'Jobserve',
        'totaljobs.com' => 'Totaljobs',
        'cwjobs.co.uk' => 'CWJobs',
        'cwjobs.com' => 'CWJobs',
        'eurojobs.com' => 'Eurojobs',
        'contractoruk.com' => 'ContractorUK',
        'outsideir35.org.uk' => 'Outside IR35',
        'freelanceradar.co' => 'Freelance Radar',
        'upwork.com' => 'Upwork',
        'freelancermap.com' => 'Freelancermap',
        'ir35jobs.co.uk' => 'IR35 Jobs',
        'outsidespy.co.uk' => 'Outside Spy',
        'computerjobs.com' => 'ComputerJobs',
        'monster.co.uk' => 'Monster',
        'monster.com' => 'Monster',
        'glassdoor.com' => 'Glassdoor',
        'glassdoor.co.uk' => 'Glassdoor',
    ];

    /**
     * Source-text fallbacks, longest first, used only when the link has no usable host.
     *
     * @var array<string, string>
     */
    public const SOURCE_HINTS = [
        'freelance radar' => 'Freelance Radar',
        'outside ir35' => 'Outside IR35',
        'outsideir35' => 'Outside IR35',
        'contractoruk' => 'ContractorUK',
        'contractor uk' => 'ContractorUK',
        'freelancermap' => 'Freelancermap',
        'computerjobs' => 'ComputerJobs',
        'totaljobs' => 'Totaljobs',
        'jobserve' => 'Jobserve',
        'cwjobs' => 'CWJobs',
        'eurojobs' => 'Eurojobs',
        'linkedin' => 'LinkedIn',
        'indeed' => 'Indeed',
        'upwork' => 'Upwork',
        'monster' => 'Monster',
        'glassdoor' => 'Glassdoor',
        'reed' => 'Reed',
    ];

    public static function name(JobApplication $app): string
    {
        $link = trim((string) $app->link);
        if ($link !== '' && self::isEmailLink($link)) {
            return 'Email';
        }

        $host = self::host($link);
        if ($host !== null) {
            foreach (self::knownLongestFirst() as $domain => $label) {
                if ($host === $domain || str_ends_with($host, '.'.$domain)) {
                    return $label;
                }
            }

            return $host;
        }

        if (self::isEmailContact($app->contact)) {
            return 'Email';
        }

        return self::fromSource((string) $app->source) ?? 'Other';
    }

    /**
     * @return array<string, string>
     */
    public static function knownLongestFirst(): array
    {
        $known = self::KNOWN;
        uksort($known, fn ($a, $b) => strlen($b) <=> strlen($a) ?: strcmp($a, $b));

        return $known;
    }

    public static function host(?string $link): ?string
    {
        $link = trim((string) $link);
        if ($link === '' || self::isEmailLink($link)) {
            return null;
        }
        if (! preg_match('#^[a-z][a-z0-9+.-]*:#i', $link)) {
            $link = 'https://'.$link;
        }
        $host = parse_url($link, PHP_URL_HOST);
        if (! is_string($host) || $host === '') {
            return null;
        }
        $host = strtolower($host);
        if (str_starts_with($host, 'www.')) {
            $host = substr($host, 4);
        }

        return $host !== '' ? $host : null;
    }

    public static function isEmailLink(string $link): bool
    {
        $link = trim($link);
        if ($link === '') {
            return false;
        }
        if (preg_match('/^mailto:/i', $link)) {
            return true;
        }

        return filter_var($link, FILTER_VALIDATE_EMAIL) !== false;
    }

    public static function isEmailContact(?string $contact): bool
    {
        $contact = trim((string) $contact);
        if ($contact === '') {
            return false;
        }
        if (filter_var($contact, FILTER_VALIDATE_EMAIL) !== false) {
            return true;
        }

        return preg_match('/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i', $contact) === 1;
    }

    public static function fromSource(?string $source): ?string
    {
        $source = mb_strtolower(trim((string) $source));
        if ($source === '') {
            return null;
        }
        foreach (self::SOURCE_HINTS as $hint => $label) {
            if (preg_match('/(?<![\p{L}\p{N}])'.preg_quote($hint, '/').'(?![\p{L}\p{N}])/u', $source)) {
                return $label;
            }
        }

        return null;
    }
}
