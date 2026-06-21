<?php

namespace Database\Seeders;

use App\Models\Article;
use Illuminate\Database\Seeder;

class ArticleSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->articles() as $article) {
            Article::query()->updateOrCreate(
                ['image' => $article['image']],
                [
                    'title' => $article['title'],
                    'content' => $article['content'],
                    'is_published' => true,
                ],
            );
        }
    }

    /**
     * @return array<int, array{image: string, title: array<string, string>, content: array<string, string>}>
     */
    private function articles(): array
    {
        return [
            [
                'image' => 'https://placehold.co/1200x900/1f1b16/faf7f0?text=Attar',
                'title' => [
                    'az' => 'Attar fəlsəfəsi: saf yağların incəliyi',
                    'ru' => 'Философия аттара: искусство чистых масел',
                    'en' => 'The Philosophy of Attar: The Art of Pure Oils',
                ],
                'content' => [
                    'az' => "Attar — yüzilliklər boyu qorunan saf yağ ənənəsidir. Spirt olmadan, yalnız təbii esanslarla hazırlanan bu ətirlər dəridə yavaş açılır və saatlarla davam edir.\n\nFirdous Parfums-da hər kompozisiya sifarişdən sonra əl ilə qarışdırılır. Biz tələsmirik — gözəl ətir səbir tələb edir.\n\nSaf yağ həm də təmizliyin simvoludur: bədənin və ruhun zərif, hörmətli bəzəyi.",
                    'ru' => "Аттар — это многовековая традиция чистых масел. Без спирта, только натуральные эссенции: такой аромат раскрывается на коже медленно и держится часами.\n\nВ Firdous Parfums каждая композиция смешивается вручную после заказа. Мы не торопимся — красивый аромат требует терпения.\n\nЧистое масло — это и символ чистоты: тонкое, уважительное украшение тела и духа.",
                    'en' => "Attar is a centuries-old tradition of pure oils. Without alcohol, made only from natural essences, the scent unfolds slowly on the skin and lingers for hours.\n\nAt Firdous Parfums every composition is blended by hand after the order is placed. We do not rush — a beautiful scent asks for patience.\n\nPure oil is also a symbol of cleanliness: a quiet, respectful adornment of body and spirit.",
                ],
            ],
            [
                'image' => 'https://placehold.co/1200x900/2a241d/faf7f0?text=Notes',
                'title' => [
                    'az' => 'Not piramidası: yuxarı, ürək və baza',
                    'ru' => 'Пирамида нот: верх, сердце и база',
                    'en' => 'The Note Pyramid: Top, Heart and Base',
                ],
                'content' => [
                    'az' => "Hər ətir üç qatdan ibarətdir. Yuxarı notlar ilk təəssüratı yaradır, ürək notları kompozisiyanın canıdır, baza isə dəridə qalan izdir.\n\nDoğru balans bu üç qatın bir-birinə yumşaq keçməsindədir. Biz hər formulanı bu harmoniya üçün tənzimləyirik.",
                    'ru' => "Каждый аромат состоит из трёх слоёв. Верхние ноты создают первое впечатление, ноты сердца — это душа композиции, а база — след, остающийся на коже.\n\nПравильный баланс — в мягком переходе между этими слоями. Мы настраиваем каждую формулу ради этой гармонии.",
                    'en' => "Every fragrance is built from three layers. Top notes form the first impression, heart notes are the soul of the composition, and the base is the trail left on skin.\n\nThe right balance lives in the gentle transition between these layers. We tune every formula for that harmony.",
                ],
            ],
            [
                'image' => 'https://placehold.co/1200x900/161310/faf7f0?text=Made+to+Order',
                'title' => [
                    'az' => 'Niyə sifarişlə hazırlayırıq',
                    'ru' => 'Почему мы создаём на заказ',
                    'en' => 'Why We Make to Order',
                ],
                'content' => [
                    'az' => "Hazır ətir rəfdə aylarla durmur. Sizin seçiminizdən sonra — aroma, həcm və flakon — biz kompozisiyanı təzə qarışdırırıq.\n\nBu, hər sifarişə təmiz, yeni hazırlanmış xarakter verir. Lüks elə təzəlikdir.",
                    'ru' => "Готовый парфюм не лежит на полке месяцами. После вашего выбора — аромат, объём и флакон — мы смешиваем композицию заново.\n\nЭто придаёт каждому заказу чистый, только что созданный характер. Роскошь — это свежесть.",
                    'en' => "Finished perfume does not sit on a shelf for months. After your choice — the scent, the volume, the bottle — we blend the composition fresh.\n\nThis gives every order a clean, newly prepared character. Freshness is the luxury.",
                ],
            ],
        ];
    }
}
