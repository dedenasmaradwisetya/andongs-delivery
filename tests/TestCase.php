<?php

namespace Tests;

use App\Support\WilayahSubang;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Storage;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Area layanan buatan admin disimpan di storage: jangan sampai tes memakai area di komputer pengembang
        Storage::fake('local');
        WilayahSubang::lupakan();
    }
}
