<?php

namespace App\Modules\Divination\Shared\Services;

use App\Models\User;
use App\Modules\ActivityHistory\Services\ActivityLogger;
use App\Modules\Divination\Shared\Models\Reading;
use App\Modules\Divination\Shared\Models\ReadingCitation;
use Illuminate\Http\Request;

class ReadingRecorder
{
    public function __construct(
        private readonly ActivityLogger $activityLogger,
    ) {}

    /**
     * Persist immutable reading snapshot + grounded citations + user activity log.
     *
     * @param  list<array{system_type:string, canonical_code:string, source_reference:string, data_version:string}>  $citations
     */
    public function record(
        User $user,
        string $readingType,
        string $school,
        string $dataVersion,
        string $locale,
        array $inputSnapshot,
        array $computedFacts,
        array $interpretation,
        array $citations = [],
        ?Request $request = null,
    ): Reading {
        $reading = Reading::create([
            'user_id' => $user->id,
            'reading_type' => strtoupper($readingType),
            'school' => $school,
            'data_version' => $dataVersion,
            'locale' => $locale,
            'input_snapshot_json' => $inputSnapshot,
            'computed_facts_json' => $computedFacts,
            'interpretation_json' => $interpretation,
        ]);

        foreach ($citations as $cite) {
            ReadingCitation::create([
                'reading_id' => $reading->id,
                'system_type' => strtoupper($cite['system_type']),
                'canonical_code' => $cite['canonical_code'],
                'source_reference' => $cite['source_reference'],
                'data_version' => $cite['data_version'],
                'created_at' => now(),
            ]);
        }

        $this->activityLogger->record(
            $user,
            'READING',
            strtoupper($readingType).'_READING_CREATED',
            [
                'vi' => "Thực hiện phiên luận giải {$readingType} ({$school} v{$dataVersion})",
                'en' => "Completed {$readingType} reading ({$school} v{$dataVersion})",
            ],
            ['reading_id' => $reading->id, 'school' => $school, 'data_version' => $dataVersion],
            $request
        );

        return $reading->load('citations');
    }

    public static function disclaimer(string $locale = 'vi'): string
    {
        return $locale === 'en'
            ? 'Reflective Notice: This reading is generated from curated esoteric rules for self-reflection only. It does not guarantee future outcomes and does not replace medical, legal, or financial advice.'
            : 'Lưu ý chiêm nghiệm: Kết quả được tính toán và diễn giải từ cơ sở dữ liệu tri thức chuẩn hóa nhằm mục đích tham khảo và tự chiêm nghiệm, không cam kết dự đoán tương lai chắc chắn và không thay thế tư vấn y tế, pháp lý hay tài chính.';
    }
}
