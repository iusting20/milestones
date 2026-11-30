<?php

namespace Tests\Unit;

use App\Models\JobApplication;
use App\Support\JobPlatform;
use Tests\TestCase;

class JobPlatformTest extends TestCase
{
    // No database: only attribute access on a new model.
    private function app(array $attrs = []): JobApplication
    {
        return new JobApplication($attrs);
    }

    public function test_normalises_well_known_hosts(): void
    {
        $this->assertSame('Indeed', JobPlatform::name($this->app(['link' => 'https://uk.indeed.com/viewjob?jk=abc'])));
        $this->assertSame('Indeed', JobPlatform::name($this->app(['link' => 'https://www.indeed.com/viewjob?jk=abc'])));
        $this->assertSame('Reed', JobPlatform::name($this->app(['link' => 'https://www.reed.co.uk/jobs/foo'])));
        $this->assertSame('Reed', JobPlatform::name($this->app(['link' => 'https://reed.com/jobs/foo'])));
        $this->assertSame('LinkedIn', JobPlatform::name($this->app(['link' => 'https://www.linkedin.com/jobs/view/123'])));
        $this->assertSame('LinkedIn', JobPlatform::name($this->app(['link' => 'https://linkedin.com/jobs/view/123'])));
        $this->assertSame('Jobserve', JobPlatform::name($this->app(['link' => 'https://london.jobserve.com/gb/en/JobListing.aspx'])));
        $this->assertSame('Outside IR35', JobPlatform::name($this->app(['link' => 'https://outsideir35.org.uk/role/1'])));
        $this->assertSame('Freelance Radar', JobPlatform::name($this->app(['link' => 'https://www.freelanceradar.co/jobs/1'])));
    }

    public function test_email_links_and_contacts(): void
    {
        $this->assertSame('Email', JobPlatform::name($this->app(['link' => 'mailto:recruiter@example.com'])));
        $this->assertSame('Email', JobPlatform::name($this->app(['link' => 'recruiter@example.com'])));
        $this->assertSame('Email', JobPlatform::name($this->app(['link' => '', 'contact' => 'Jane <jane@agency.com>'])));
        $this->assertSame('Reed', JobPlatform::name($this->app([
            'link' => 'https://www.reed.co.uk/jobs/foo',
            'contact' => 'jane@agency.com',
        ])));
    }

    public function test_unknown_host_is_the_bare_domain(): void
    {
        $this->assertSame('sandersonplc.com', JobPlatform::name($this->app(['link' => 'https://www.sandersonplc.com/job/1'])));
        $this->assertSame('weareemporia.com', JobPlatform::name($this->app(['link' => 'https://www.weareemporia.com/roles/1'])));
        $this->assertSame('morson.com', JobPlatform::name($this->app(['link' => 'www.morson.com/job/1'])));
    }

    public function test_source_is_used_only_without_a_host(): void
    {
        $this->assertSame('Reed', JobPlatform::name($this->app(['link' => '', 'source' => 'Reed / Harvey Nash'])));
        $this->assertSame('LinkedIn', JobPlatform::name($this->app(['link' => '', 'source' => 'Oliver James (LinkedIn post)'])));
        $this->assertSame('Freelance Radar', JobPlatform::name($this->app(['link' => '', 'source' => 'Freelance Radar (LinkedIn post)'])));
        $this->assertSame('Outside IR35', JobPlatform::name($this->app([
            'link' => 'https://outsideir35.org.uk/role/1',
            'source' => 'outsideir35.org.uk (via LinkedIn)',
        ])));
    }

    public function test_other_when_nothing_can_be_derived(): void
    {
        $this->assertSame('Other', JobPlatform::name($this->app(['link' => '', 'source' => '', 'contact' => 'Jane Doe'])));
        $this->assertSame('Other', JobPlatform::name($this->app([])));
    }
}
