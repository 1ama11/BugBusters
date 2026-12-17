<?php

declare(strict_types=1);

namespace Tests\Unit\BugDetails;

use App\Repositories\Contracts\AttachmentRepositoryInterface;
use App\Services\AttachmentService;
use PHPUnit\Framework\TestCase;

/** Upload checks (FR-4.4, FR-4.5, NFR-11). Owner: Abdelrahman. */
final class AttachmentCheckTest extends TestCase
{
    private AttachmentService $service;
    /** @var list<string> */
    private array $tempFiles = [];

    protected function setUp(): void
    {
        $repo = $this->createStub(AttachmentRepositoryInterface::class);
        $this->service = new AttachmentService($repo, sys_get_temp_dir(), 1024 * 1024); // 1 MB limit
    }

    protected function tearDown(): void
    {
        array_map('unlink', $this->tempFiles);
    }

    private function file(string $bytes): string
    {
        $path = tempnam(sys_get_temp_dir(), 'bt');
        file_put_contents($path, $bytes);
        return $this->tempFiles[] = $path;
    }

    public function testRealPngAndTextFileAreAccepted(): void
    {
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8DwHwAFBQIAX8jx0gAAAABJRU5ErkJggg==');
        $this->assertNull($this->service->check('shot.png', $this->file($png), strlen($png)));
        $this->assertNull($this->service->check('app.log', $this->file("error at line 3\n"), 16));
    }

    public function testProgramRenamedToPngIsRejected(): void
    {
        $exe = "MZ\x90\x00\x03\x00\x00\x00\x04\x00\x00\x00\xff\xff\x00\x00";
        $this->assertSame('"fake.png" was skipped: this file type is not allowed.', $this->service->check('fake.png', $this->file($exe), strlen($exe)));
    }

    public function testSvgAndUnknownExtensionsAreRejected(): void
    {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>';
        $this->assertNotNull($this->service->check('x.svg', $this->file($svg), strlen($svg)));
        $this->assertNotNull($this->service->check('run.exe', $this->file('text'), 4));
    }

    public function testTooLargeFileIsSkippedWithItsName(): void
    {
        $this->assertSame('"big.txt" was skipped: it is larger than 1 MB.', $this->service->check('big.txt', $this->file('a'), 2 * 1024 * 1024));
    }
}
