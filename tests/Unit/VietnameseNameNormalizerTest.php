<?php

namespace Tests\Unit;

use App\Modules\Shared\Support\VietnameseNameNormalizer;
use PHPUnit\Framework\TestCase;

class VietnameseNameNormalizerTest extends TestCase
{
    public function test_it_normalizes_vietnamese_diacritics_and_d_stroke(): void
    {
        $this->assertSame('NGUYEN MINH ANH', VietnameseNameNormalizer::normalize('Nguyễn Minh Anh'));
        $this->assertSame('DANG THI HUONG', VietnameseNameNormalizer::normalize('Đặng Thị Hương'));
        $this->assertSame('DOAN VAN DUC', VietnameseNameNormalizer::normalize('  đoàn   văn   đức  '));
    }

    public function test_it_strips_numbers_and_special_characters(): void
    {
        $this->assertSame('TRAN QUOC BAO', VietnameseNameNormalizer::normalize('Trần Quốc Bảo 1996!@#'));
        $this->assertSame('', VietnameseNameNormalizer::normalize('   '));
    }
}
