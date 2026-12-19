<?php

namespace App\Modules\Divination\Tarot\Engines;

use App\Modules\Divination\Tarot\Knowledge\TarotKnowledgeRepository;
use InvalidArgumentException;

/**
 * Pure deterministic / CSPRNG Calculation Engine for Tarot draws.
 * Supports both preset spreads and interactive manual selection (3-7 cards from full 78-card deck).
 */
class TarotDrawEngine
{
    public function __construct(
        private readonly TarotKnowledgeRepository $knowledge,
    ) {}

    public function draw(
        string $spreadCode = 'three_card_action',
        bool $allowReversed = true,
        ?int $deterministicSeed = null,
    ): array {
        $spread = $this->knowledge->findSpread($spreadCode);
        if ($spread === null) {
            throw new InvalidArgumentException("Unsupported Tarot spread: {$spreadCode}");
        }

        $deck = $this->knowledge->allCards();
        $count = count($deck);
        $positions = $spread['positions'];
        $drawCount = count($positions);

        if ($deterministicSeed !== null) {
            $rng = new \Random\Randomizer(new \Random\Engine\Mt19937($deterministicSeed));
            $indices = range(0, $count - 1);
            $selectedIndices = array_slice($rng->shuffleArray($indices), 0, $drawCount);
        } else {
            $indices = range(0, $count - 1);
            for ($i = $count - 1; $i > 0; $i--) {
                $j = random_int(0, $i);
                [$indices[$i], $indices[$j]] = [$indices[$j], $indices[$i]];
            }
            $selectedIndices = array_slice($indices, 0, $drawCount);
        }

        $drawnCards = [];
        foreach ($positions as $idx => $position) {
            $card = $deck[$selectedIndices[$idx]];
            $isReversed = false;
            if ($allowReversed) {
                $isReversed = $deterministicSeed !== null
                    ? (($selectedIndices[$idx] + $idx) % 3 === 0)
                    : (random_int(1, 100) <= 35);
            }

            $drawnCards[] = [
                'position_index' => $idx + 1,
                'position_code' => $position['code'],
                'position_name_i18n' => $position['name_i18n'],
                'canonical_code' => $card['canonical_code'],
                'arcana' => $card['arcana'],
                'suit' => $card['suit'],
                'number' => $card['number'],
                'element' => $card['element'],
                'image_url' => $card['image_url'] ?? null,
                'orientation' => $isReversed ? 'REVERSED' : 'UPRIGHT',
            ];
        }

        $meta = $this->knowledge->metadata();

        return [
            'school' => $meta['school'],
            'data_version' => $meta['version'],
            'mode' => 'spread',
            'topic' => null,
            'spread_code' => $spreadCode,
            'spread_name_i18n' => $spread['name_i18n'],
            'allow_reversed' => $allowReversed,
            'cards' => $drawnCards,
        ];
    }

    /**
     * Resolve user-picked cards (3 to 7 unique cards from the 78-card deck)
     * for either Question mode or Topic mode (love, finance, health, career, general).
     *
     * @param  list<string>  $selectedCodes
     */
    public function resolveSelection(
        array $selectedCodes,
        bool $allowReversed = true,
        string $mode = 'question',
        ?string $topic = null,
    ): array {
        $uniqueCodes = array_values(array_unique($selectedCodes));
        $n = count($uniqueCodes);
        if ($n < 3 || $n > 7) {
            throw new InvalidArgumentException('Vui lòng chọn từ 3 đến 7 lá bài khác nhau.');
        }

        $positionTemplates = [
            ['code' => 'core_energy', 'name_i18n' => ['vi' => 'Năng lượng cốt lõi', 'en' => 'Core Energy']],
            ['code' => 'present_state', 'name_i18n' => ['vi' => 'Bối cảnh hiện tại', 'en' => 'Present Situation']],
            ['code' => 'challenge', 'name_i18n' => ['vi' => 'Thử thách / Điểm nghẽn', 'en' => 'Challenge / Friction']],
            ['code' => 'hidden_influence', 'name_i18n' => ['vi' => 'Yếu tố ẩn bên trong', 'en' => 'Hidden Influence']],
            ['code' => 'guidance', 'name_i18n' => ['vi' => 'Gợi ý hành động', 'en' => 'Mindful Guidance']],
            ['code' => 'external_factor', 'name_i18n' => ['vi' => 'Tác động xung quanh', 'en' => 'External Factor']],
            ['code' => 'emerging_direction', 'name_i18n' => ['vi' => 'Xu hướng gợi mở', 'en' => 'Emerging Direction']],
        ];

        $drawnCards = [];
        foreach ($uniqueCodes as $idx => $code) {
            $card = $this->knowledge->findCard($code);
            if ($card === null) {
                throw new InvalidArgumentException("Unknown Tarot card code: {$code}");
            }
            $pos = $positionTemplates[$idx];
            $isReversed = $allowReversed && (random_int(1, 100) <= 35);

            $drawnCards[] = [
                'position_index' => $idx + 1,
                'position_code' => $pos['code'],
                'position_name_i18n' => $pos['name_i18n'],
                'canonical_code' => $card['canonical_code'],
                'arcana' => $card['arcana'],
                'suit' => $card['suit'],
                'number' => $card['number'],
                'element' => $card['element'],
                'image_url' => $card['image_url'] ?? null,
                'orientation' => $isReversed ? 'REVERSED' : 'UPRIGHT',
            ];
        }

        $meta = $this->knowledge->metadata();

        return [
            'school' => $meta['school'],
            'data_version' => $meta['version'],
            'mode' => $mode,
            'topic' => $topic,
            'spread_code' => "custom_{$n}_cards",
            'spread_name_i18n' => [
                'vi' => "Trải bài tự chọn {$n} lá (78 lá RWS)",
                'en' => "Custom {$n}-Card Reading (78 RWS)",
            ],
            'allow_reversed' => $allowReversed,
            'cards' => $drawnCards,
        ];
    }
}
