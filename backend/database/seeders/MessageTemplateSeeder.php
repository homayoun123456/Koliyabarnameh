<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\MessageTemplate;
use Illuminate\Database\Seeder;

/**
 * قالب‌های پیام سراسری (tenant_id = null) به ۵ زبان.
 * هر tenant می‌تواند نسخه اختصاصی خودش را بسازد که اولویت دارد.
 */
class MessageTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $templates = [
            // هشدار سطح ۱ — روند میان‌روز پایین
            'low_urine_intraday' => [
                'fa' => 'حجم ادرار ثبت‌شده امروز شما هنوز کمتر از حد مطلوب است. لطفاً مصرف مایعات و ثبت دقیق دفعات ادرار را ادامه دهید.',
                'en' => 'Your recorded urine output today is still below the recommended level. Please continue drinking fluids and logging each urination.',
                'tr' => 'Bugün kaydedilen idrar miktarınız hâlâ önerilen seviyenin altında. Lütfen sıvı tüketmeye ve her idrarı kaydetmeye devam edin.',
                'ar' => 'كمية البول المسجلة اليوم لا تزال أقل من المستوى الموصى به. يرجى الاستمرار في شرب السوائل وتسجيل كل مرة تبول.',
                'tk' => 'Şu gün bellige alnan peşew mukdaryňyz entek maslahat berilýän derejeden pes. Suwuklyk içmegi we her peşewi bellige almagy dowam ediň.',
            ],
            // هشدار سطح ۲ — KPI روزانه محقق نشد
            'low_urine_warning' => [
                'fa' => '{name} عزیز، خروجی ادرار ثبت‌شده شما در ۲۴ ساعت گذشته {volume_ml} میلی‌لیتر و کمتر از هدف {target_ml} بوده است. لطفاً طبق دستور پزشک مصرف مایعات را افزایش دهید و در صورت درد، تب یا علائم غیرعادی اطلاع دهید.',
                'en' => 'Dear {name}, your recorded urine output in the last 24 hours was {volume_ml} ml, below the {target_ml} ml target. Please increase fluid intake as instructed and report any pain, fever, or unusual symptoms.',
                'tr' => 'Sayın {name}, son 24 saatte kaydedilen idrar miktarınız {volume_ml} ml olup {target_ml} ml hedefinin altındadır. Lütfen doktorunuzun önerdiği şekilde sıvı alımınızı artırın; ağrı, ateş veya olağandışı belirtilerde bildirin.',
                'ar' => 'عزيزي {name}، كمية البول المسجلة خلال الـ24 ساعة الماضية {volume_ml} مل، وهي أقل من الهدف {target_ml} مل. يرجى زيادة شرب السوائل حسب تعليمات الطبيب والإبلاغ عن أي ألم أو حمى أو أعراض غير طبيعية.',
                'tk' => 'Hormatly {name}, soňky 24 sagatda bellige alnan peşew mukdaryňyz {volume_ml} ml bolup, {target_ml} ml maksatdan pesdir. Lukmanyň görkezmesi boýunça suwuklyk içmegi köpeldiň; agyry, gyzzyrma ýa-da adaty bolmadyk alamatlar bolsa habar beriň.',
            ],
            // یادآور ویزیت ۲۴ ساعت قبل
            'visit_reminder_24h' => [
                'fa' => '{name} عزیز، یادآوری: نوبت ویزیت شما فردا ساعت {slot_time} نزد {doctor} است. در صورت نیاز به تغییر، از اپ اقدام کنید.',
                'en' => 'Dear {name}, reminder: your appointment with {doctor} is tomorrow at {slot_time}. Use the app if you need to reschedule.',
                'tr' => 'Sayın {name}, hatırlatma: {doctor} ile randevunuz yarın saat {slot_time}. Değişiklik için uygulamayı kullanın.',
                'ar' => 'عزيزي {name}، تذكير: موعدك مع {doctor} غداً الساعة {slot_time}. لتغيير الموعد استخدم التطبيق.',
                'tk' => 'Hormatly {name}, ýatlatma: {doctor} bilen duşuşygyňyz ertir sagat {slot_time}. Üýtgetmek üçin programmany ulanyň.',
            ],
            // یادآور ویزیت ۲ ساعت قبل
            'visit_reminder_2h' => [
                'fa' => '{name} عزیز، نوبت شما امروز ساعت {slot_time} است. لطفاً به‌موقع حاضر شوید.',
                'en' => 'Dear {name}, your appointment is today at {slot_time}. Please arrive on time.',
                'tr' => 'Sayın {name}, randevunuz bugün saat {slot_time}. Lütfen zamanında gelin.',
                'ar' => 'عزيزي {name}، موعدك اليوم الساعة {slot_time}. يرجى الحضور في الوقت المحدد.',
                'tk' => 'Hormatly {name}, duşuşygyňyz şu gün sagat {slot_time}. Wagtynda geliň.',
            ],
            // پیگیری no-show
            'visit_no_show_followup' => [
                'fa' => '{name} عزیز، متأسفانه در نوبت امروز حاضر نشدید. برای رزرو مجدد از اپ اقدام کنید یا با ما تماس بگیرید.',
                'en' => 'Dear {name}, you missed your appointment today. Please rebook via the app or contact us.',
                'tr' => 'Sayın {name}, bugünkü randevunuza gelmediniz. Uygulamadan yeniden randevu alın veya bizimle iletişime geçin.',
                'ar' => 'عزيزي {name}، لم تحضر موعدك اليوم. يرجى إعادة الحجز عبر التطبيق أو التواصل معنا.',
                'tk' => 'Hormatly {name}, şu günki duşuşygyňyza gelmediňiz. Programma arkaly täzeden ýazylyň ýa-da biziň bilen habarlaşyň.',
            ],
            // دعوت به نظرسنجی
            'survey_invitation' => [
                'fa' => '{name} عزیز، از انتخاب مرکز ما سپاسگزاریم. نظر شما درباره روند درمان برای ما ارزشمند است: {survey_link}',
                'en' => 'Dear {name}, thank you for choosing our center. Your feedback about your treatment matters to us: {survey_link}',
                'tr' => 'Sayın {name}, merkezimizi seçtiğiniz için teşekkürler. Tedaviniz hakkındaki görüşünüz bizim için değerli: {survey_link}',
                'ar' => 'عزيزي {name}، شكراً لاختيارك مركزنا. رأيك في رحلة علاجك مهم لنا: {survey_link}',
                'tk' => 'Hormatly {name}, merkezimizi saýlanyňyz üçin sag boluň. Bejergiňiz baradaky pikiriňiz biziň üçin gymmatly: {survey_link}',
            ],
            // دعوت referral
            'referral_invite' => [
                'fa' => '{name} عزیز، با کد دعوت {code} دوستان‌تان را به اپ دعوت کنید و اشتراک هدیه بگیرید: {invite_link}',
                'en' => 'Dear {name}, invite your friends with code {code} and earn free subscription time: {invite_link}',
                'tr' => 'Sayın {name}, {code} koduyla arkadaşlarınızı davet edin ve hediye abonelik kazanın: {invite_link}',
                'ar' => 'عزيزي {name}، ادعُ أصدقاءك بالرمز {code} واحصل على اشتراك هدية: {invite_link}',
                'tk' => 'Hormatly {name}, {code} kody bilen dostlaryňyzy çagyryň we sowgat abuna gazanyň: {invite_link}',
            ],
            // فاز ۷ — پیشنهاد اسلات آزادشده به لیست انتظار
            'waitlist_slot_freed' => [
                'fa' => '{name} عزیز، یک نوبت خالی نزد {doctor} در {slot_time} آزاد شد. برای رزرو سریع از اپ اقدام کنید؛ این پیشنهاد محدود است.',
                'en' => 'Dear {name}, a slot with {doctor} at {slot_time} just opened up. Book quickly via the app; this offer is limited.',
                'tr' => 'Sayın {name}, {doctor} ile {slot_time} için bir randevu boşaldı. Uygulamadan hızlıca rezervasyon yapın; bu teklif sınırlıdır.',
                'ar' => 'عزيزي {name}، أصبح موعد متاحاً مع {doctor} في {slot_time}. احجز سريعاً عبر التطبيق؛ هذا العرض محدود.',
                'tk' => 'Hormatly {name}, {doctor} bilen {slot_time} üçin bir orun boşady. Programma arkaly çalt ýazylyň; bu teklip çäklidir.',
            ],
            // اطلاع پاداش
            'reward_granted' => [
                'fa' => 'تبریک {name}! بابت «{event_label}» دعوت‌شده شما، {gift_days} روز اشتراک هدیه و {points} امتیاز دریافت کردید.',
                'en' => 'Congratulations {name}! Your referral completed "{event_label}" — you earned {gift_days} days of free subscription and {points} points.',
                'tr' => 'Tebrikler {name}! Davet ettiğiniz kişi "{event_label}" tamamladı — {gift_days} gün hediye abonelik ve {points} puan kazandınız.',
                'ar' => 'تهانينا {name}! أكمل مدعوّك "{event_label}" — حصلت على {gift_days} يوماً اشتراكاً مجانياً و{points} نقطة.',
                'tk' => 'Gutlaýarys {name}! Çagyran adamyňyz "{event_label}" tamamlady — {gift_days} gün sowgat abuna we {points} bal gazandyňyz.',
            ],
        ];

        foreach ($templates as $key => $locales) {
            foreach ($locales as $locale => $body) {
                MessageTemplate::updateOrCreate(
                    ['tenant_id' => null, 'key' => $key, 'channel' => 'sms', 'locale' => $locale],
                    ['body' => $body, 'is_active' => true],
                );
            }
        }
    }
}
