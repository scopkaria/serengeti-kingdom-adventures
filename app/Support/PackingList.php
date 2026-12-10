<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Storage;

/**
 * The Kilimanjaro packing list page (/kilimanjaro-packing-list) and its free PDF, the
 * Serengeti Kingdom Adventures Mountain Packing Guide. The text is the guide's own, in English;
 * the page shows it in the visitor's language through the interface translations
 * (lang/*.json). The PDF is uploaded in Mountains → Packing List.
 */
class PackingList
{
    /**
     * The setting holding the PDF's path on the private "local" disk: it is only handed out
     * through a signed link, after the visitor leaves their name and email.
     */
    public const PDF_SETTING = 'packing_guide_pdf';

    public const PDF_NAME = 'Serengeti-Kingdom-Adventures-Mountain-Packing-Guide.pdf';

    public const TAGS = ['essential' => 'Essential', 'recommended' => 'Recommended', 'optional' => 'Optional', 'provided' => 'Provided'];

    public static function pdfPath(): ?string
    {
        $path = Setting::get(self::PDF_SETTING);

        return filled($path) && Storage::disk('local')->exists($path) ? $path : null;
    }

    public static function hasPdf(): bool
    {
        return static::pdfPath() !== null;
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public static function stats(): array
    {
        return [
            ['value' => '5', 'label' => 'climate zones from rainforest to glacier'],
            ['value' => '32 lb', 'label' => 'porter limit for your packed duffel'],
            ['value' => '3–4 L', 'label' => 'water to drink every day on the trail'],
            ['value' => '-20°C', 'label' => 'possible wind chill on summit night'],
        ];
    }

    /**
     * @return array<int, array{title: string, text: string}>
     */
    public static function goldenRules(): array
    {
        return [
            ['title' => 'Stay under 32 lb.', 'text' => 'Your porter’s load limit is 32 lb / 14.5 kg for your duffel, fully packed. Weigh it at home.'],
            ['title' => 'Layers, not bulk.', 'text' => 'Several thin layers beat one thick coat – you add and remove them as the climate changes.'],
            ['title' => 'No cotton.', 'text' => 'Cotton holds sweat and rain and chills you fast. Choose wool or synthetics.'],
            ['title' => 'Keep it dry.', 'text' => 'Everything in the duffel goes inside dry bags. A wet sleeping bag at 4,600 m is dangerous.'],
            ['title' => 'Break in your boots.', 'text' => 'New boots cause blisters. Wear them on at least two long hikes before the trip.'],
        ];
    }

    /**
     * Kilimanjaro's climate zones, from the summit down.
     *
     * @return array<int, array{name: string, altitude: string, temperature: string, wear: string, color: string}>
     */
    public static function zones(): array
    {
        return [
            ['name' => 'Arctic summit', 'altitude' => '5,000–5,895 m', 'temperature' => '-20° to -7°C', 'wear' => 'Full summit system', 'color' => '#eceff1'],
            ['name' => 'Alpine desert', 'altitude' => '4,000–5,000 m', 'temperature' => '-10° to 25°C', 'wear' => 'Sun by day, down jacket by night', 'color' => '#c9b28c'],
            ['name' => 'Heath & moorland', 'altitude' => '2,800–4,000 m', 'temperature' => '0° to 20°C', 'wear' => 'Fleece, wind shell, warm hat', 'color' => '#9ca36b'],
            ['name' => 'Montane rainforest', 'altitude' => '1,800–2,800 m', 'temperature' => '12° to 25°C', 'wear' => 'Light layers + rain gear', 'color' => '#3f6b47'],
            ['name' => 'Cultivated foothills', 'altitude' => '800–1,800 m', 'temperature' => '20° to 30°C', 'wear' => 'Shorts or light pants, sun hat', 'color' => '#86a86a'],
        ];
    }

    /**
     * @return array<int, array{name: string, job: string, items: string}>
     */
    public static function layers(): array
    {
        return [
            ['name' => 'Base layer', 'job' => 'Wicks sweat off your skin', 'items' => 'Thermal tops & bottoms, wicking shirts'],
            ['name' => 'Mid layer', 'job' => 'Traps warm air', 'items' => 'Midweight fleece jacket, fleece pants'],
            ['name' => 'Insulation', 'job' => 'Holds heat when you stop', 'items' => 'Heavy fleece + down or ski jacket'],
            ['name' => 'Shell', 'job' => 'Blocks wind, rain & snow', 'items' => 'Waterproof jacket & shell pants'],
        ];
    }

    /**
     * @return array<int, array{title: string, text: string, items: array<int, string>}>
     */
    public static function whatGoesWhere(): array
    {
        return [
            ['title' => 'Duffel bag', 'text' => 'Carried by your porter between camps', 'items' => ['Sleeping bag in compression sack', 'Spare clothing & thermal layers', 'Summit jacket, fleece pants, mittens', 'Camp shoes', 'Toiletries & towel', 'Spare snacks, batteries, power bank', 'Packed in dry bags; max 32 lb / 14.5 kg']],
            ['title' => 'Day pack', 'text' => 'Carried by you every day', 'items' => ['Water: 2–3 litres', 'Rain jacket & shell pants', 'Fleece, warm hat, light gloves', 'Sun hat, sunglasses, sunscreen, lip balm', 'Headlamp + spare batteries', 'Snacks, electrolytes, personal meds', 'Blister kit, hand sanitiser, wipes, toilet paper', 'Phone / camera, power bank']],
            ['title' => 'Arusha lodge storage', 'text' => 'Locked, waiting for your return', 'items' => ['Rolling suitcase', 'Safari & Zanzibar clothing', 'Souvenirs', 'Clean clothes for after the climb', 'Large camera if not taken up the mountain']],
            ['title' => 'With our Arusha office', 'text' => 'For safekeeping – you receive a receipt', 'items' => ['Passport', 'Cash', 'Credit and ATM cards', 'Jewellery and watches', 'Other valuables', 'Keep a copy of your passport page with you']],
        ];
    }

    /**
     * The packing lists. Each item: name, quantity, why, tag, carried in the day pack, can be hired in Arusha.
     *
     * @return array<string, array{title: string, icon: string, intro: string, tip: ?string, items: array<int, array{name: string, qty: string, text: string, tag: string, day: bool, hire: bool}>}>
     */
    public static function sections(): array
    {
        $item = fn (string $name, string $qty, string $text, string $tag, bool $day = false, bool $hire = false) => compact('name', 'qty', 'text', 'tag', 'day', 'hire');

        return [
            'bags' => [
                'title' => 'Bags & Packing System',
                'icon' => 'briefcase',
                'intro' => 'You will travel with two bags on the mountain. Your duffel is carried by a porter between camps and you will not see it during the day. Your day pack stays on your back and holds everything you need between breakfast and camp.',
                'tip' => 'Pack your duffel in this order: sleeping bag at the bottom, summit clothing in one dry bag, spare daily clothing in another, camp shoes and toiletries on top. Your tent routine becomes the same every night.',
                'items' => [
                    $item('Duffel bag or large soft backpack', '1', '90–120 litres, soft-sided, no wheels and no rigid frame – porters carry it on their heads and shoulders. Waterproof fabric is best, and a bright colour is easy to spot at camp. Packed, it must not exceed 32 lb / 14.5 kg or 62 linear inches (L+W+D).', 'essential', false, true),
                    $item('Day pack with padded hip belt', '1', '30–40 litres. A hip belt moves weight off your shoulders; side pockets for bottles; hydration-bladder sleeve if you use one. Test it on long training hikes before you fly.', 'essential', true, true),
                    $item('Day pack rain cover', '1', 'Rain, mist and dust are constant in the forest and on the saddle. Most packs are not waterproof on their own.', 'essential', true),
                    $item('Dry bags / waterproof pack liners', '3–5', 'Pack your sleeping bag, summit layers and electronics in separate roll-top dry bags inside the duffel. This is the single best insurance against a wet night.', 'essential'),
                    $item('Compression stuff sack for sleeping bag', '1', 'Waterproof compression sacks halve the volume of a down bag and keep it dry.', 'recommended'),
                    $item('Packing cubes / organisers', '2–4', 'Separate clean, worn and summit clothing so you are not unpacking everything in a cold tent.', 'optional'),
                    $item('Reusable zip bags', '6–10', 'For toiletries, snacks, documents and rubbish. Single-use plastic carrier bags are banned in Tanzania and may be confiscated on arrival.', 'recommended', true),
                    $item('Small padlock or cable ties', '1–2', 'To secure duffel zips in transit and in hotel storage.', 'optional'),
                    $item('Rolling suitcase (stays in Arusha)', '1', 'Pack your duffel inside it for the flight, then leave the suitcase with your safari and Zanzibar clothes in locked storage at your Arusha lodge.', 'optional'),
                ],
            ],
            'footwear' => [
                'title' => 'Footwear',
                'icon' => 'map',
                'intro' => 'Your feet carry you roughly 60–100 km on Kilimanjaro. Comfort and dry socks matter more than any other piece of gear.',
                'tip' => 'Change into dry socks and camp shoes as soon as you reach camp, and loosen your boot laces so they air out. On the descent, tighten laces over the instep so your toes do not hit the front of the boot.',
                'items' => [
                    $item('Waterproof hiking boots with ankle support', '1 pair', 'Gore-Tex (or similar) membrane, firm ankle support, good grip, medium weight. Fit them with two pairs of wool socks and leave a thumb’s width at the toe for the long descent. Break them in with at least two long hikes – never bring brand-new boots.', 'essential', false, true),
                    $item('Trail shoes / camp shoes', '1 pair', 'For the lower mountain and around camp so your boots can air out. Use proper trail shoes with lugged soles – ordinary sneakers slip on wet trails and camp rocks.', 'essential'),
                    $item('Heavyweight wool hiking socks', '1–2 pairs', 'Reserved for summit night. Merino wool keeps warmth even when damp.', 'essential'),
                    $item('Midweight hiking socks', '4 pairs', 'Daily trekking socks. Wool or synthetic – never cotton, which traps moisture and causes blisters.', 'essential'),
                    $item('Lightweight / liner socks', '2 pairs', 'Worn under hiking socks to reduce friction, or alone on warm lower days.', 'recommended'),
                    $item('Tall gaiters', '1 pair', 'Keep mud, scree, dust and snow out of your boots. Highly recommended in the rainy season and on Ol Doinyo Lengai’s ash slopes.', 'recommended', true, true),
                ],
            ],
            'head' => [
                'title' => 'Head, Face & Eyes',
                'icon' => 'sun',
                'intro' => 'At the equator and at altitude the sun is fierce, while summit night can bring wind chill well below freezing. You need protection for both extremes.',
                'tip' => 'Wear your headlamp under your hood on summit night and keep the spare batteries in a chest pocket. If the lamp dims, swap batteries rather than shaking it – cold, not empty, is usually the problem.',
                'items' => [
                    $item('Wide-brim sun hat or cap with neck cover', '1', 'For the lower and middle mountain. Breathable and quick-drying.', 'essential', true),
                    $item('Warm wool or fleece hat (beanie)', '1', 'Covers your ears; used every evening at camp and on summit night.', 'essential', true),
                    $item('Balaclava and/or neck gaiter (buff)', '1–2', 'On summit night pull it over your nose and tuck it into your jacket against the wind. A buff also filters dust on the alpine desert.', 'essential', true),
                    $item('Large bandanas', '2', 'Sun shade, dust mask, sweat rag, pot holder – always useful.', 'recommended', true),
                    $item('Polarised sunglasses, UV 400 (category 3–4)', '1', 'Essential above the clouds and near the glaciers, where reflected light can cause snow blindness. Wrap-around or glacier-style is best.', 'essential', true, true),
                    $item('Headlamp, 300+ lumens', '1', 'For camp at night and the midnight summit start. Choose one that takes standard AAA/AA batteries.', 'essential', true),
                    $item('Spare headlamp batteries (lithium)', '2 sets', 'Lithium cells resist cold far better than alkaline. Keep spares in an inside pocket on summit night.', 'essential', true),
                ],
            ],
            'upper' => [
                'title' => 'Upper-Body Layers',
                'icon' => 'layers',
                'intro' => 'Dress in layers you can add and remove as you climb through five climate zones. Wicking fabrics (merino, polyester, nylon blends) only – no cotton.',
                'tip' => 'Start each morning slightly cool. You warm up within ten minutes of walking, and stopping to remove layers breaks your rhythm and lets sweat build up.',
                'items' => [
                    $item('Short-sleeve wicking shirts', '2', 'For the warm forest days.', 'essential'),
                    $item('Long-sleeve wicking shirts', '3–4', 'Protect your arms from sun and are the daily base layer higher up.', 'essential'),
                    $item('Thermal top – midweight', '1', 'Sleepwear and cold-morning base layer.', 'essential'),
                    $item('Thermal top – heavyweight (wool)', '1', 'Summit-night base layer. Keep it clean and dry for that night.', 'essential'),
                    $item('Midweight fleece jacket', '1', 'Your everyday warm layer – on most hiking days and at camp. A hood adds warmth.', 'essential', true),
                    $item('Heavy fleece or synthetic insulated jacket', '1', 'Worn under your summit jacket. Polartec 200–300 weight is ideal.', 'essential'),
                    $item('Waterproof rain jacket (hard shell)', '1', 'Truly waterproof, not merely water-resistant – for rainforest, rainy days and walking through cloud. Also your wind layer.', 'essential', true),
                    $item('Winter down jacket or ski jacket with hood', '1', 'Your warmest layer, comfortable to around -15°C / 5°F. Used at high camps and on summit night.', 'essential', false, true),
                    $item('Rain poncho', '1', 'An extra that covers you and your day pack in heavy rain.', 'optional', true),
                    $item('Sports bras (wicking)', '1–2', 'Quick-drying fabric.', 'essential'),
                    $item('Underwear (wicking, quick-dry)', '6–9', 'Synthetic or merino. One per day plus a spare.', 'essential'),
                ],
            ],
            'lower' => [
                'title' => 'Lower-Body Layers',
                'icon' => 'layers',
                'intro' => 'Your legs need the same layering logic: light and breathable low down, windproof and warm at the top.',
                'tip' => 'Shell pants with full-length side zips can be pulled on over boots at a rest stop in seconds – worth the extra cost on summit night.',
                'items' => [
                    $item('Lightweight trekking pants', '2–3 pairs', 'Zip-off (convertible) styles double as shorts and are perfect for safari afterwards.', 'essential'),
                    $item('Wind/waterproof shell pants', '1 pair', 'Rain pants in the forest and your outer shell on summit night over fleece pants. Side zips make them easy to pull on over boots.', 'essential', true),
                    $item('Thermal bottoms – midweight', '1', 'Sleepwear and cold mornings.', 'essential'),
                    $item('Thermal bottoms – heavyweight', '1', 'Summit-night base layer.', 'essential'),
                    $item('Heavy fleece pants, or insulated ski pants/bibs', '1 pair', 'Summit warmth: fleece pants under your shell pants, or one pair of insulated ski pants instead of both.', 'essential', false, true),
                    $item('Shorts', '1 pair', 'For warm lower slopes and camp at the start.', 'optional'),
                ],
            ],
            'hands' => [
                'title' => 'Hands',
                'icon' => 'hand',
                'intro' => 'Cold hands end more summit attempts than tired legs. You need a light system and a seriously warm one.',
                'tip' => 'Put a hand warmer inside each mitten before you leave high camp, not when your fingers are already numb.',
                'items' => [
                    $item('Lightweight gloves (waterproof is best)', '1 pair', 'From day two onwards, while gripping poles in cool, wet air.', 'essential', true),
                    $item('Glove liners', '1 pair', 'Thin wool or synthetic. Wear them alone on the lower mountain, and inside mittens on summit night so you can briefly use your fingers.', 'essential', true),
                    $item('Insulated mittens or expedition gloves', '1 pair', 'Ski or snowmobile warmth, waterproof outer. Mittens are warmer than gloves because your fingers share heat.', 'essential', false, true),
                    $item('Hand and foot warmers', '4–6 pairs', 'Air-activated warmers lose power in thin air – choose high-altitude types where possible, and carry a few spares.', 'recommended', true),
                ],
            ],
            'sleeping' => [
                'title' => 'Sleeping',
                'icon' => 'moon',
                'intro' => 'Good sleep is part of acclimatisation. Nights at high camp regularly drop well below freezing.',
                'tip' => 'Change into dry thermals before you get into your sleeping bag, never sleep in the clothes you hiked in, and eat a snack before bed – digestion helps keep you warm.',
                'items' => [
                    $item('Sleeping bag, comfort rating -10°C / 14°F or lower', '1', 'Mummy shape with a hood. If you sleep cold, choose a bag rated -12°C to -18°C (10°F to 0°F). Store it in a waterproof compression sack.', 'essential', false, true),
                    $item('Sleeping bag liner (fleece or thermal)', '1', 'Adds roughly 3–8°C of warmth and keeps the bag clean.', 'recommended', false, true),
                    $item('Sleeping pad (mattress)', '—', 'Provided by Serengeti Kingdom Adventures.', 'provided'),
                    $item('Pillow', '—', 'Provided by Serengeti Kingdom Adventures. Bring your own pillowcase if you like.', 'provided'),
                    $item('Earplugs and eye mask', '1 set', 'Camps are busy at dawn and tents flap in the wind.', 'recommended'),
                ],
            ],
            'water' => [
                'title' => 'Water & Trail Food',
                'icon' => 'beaker',
                'intro' => 'Plan to drink 3–4 litres a day. Our crew boils and treats your water each day and provides all meals; the snacks below are your personal top-up.',
                'tip' => 'Track your intake by counting bottle refills. Two full 1-litre bottles before lunch, two more before dinner, plus tea and soup, keeps you on target.',
                'items' => [
                    $item('Two 1-litre wide-mouth bottles (Nalgene type)', '2', 'Wide mouths freeze shut less easily. Can be filled with hot water at night as a sleeping-bag warmer.', 'essential', true),
                    $item('Insulated bottle covers', '2', 'Stop water freezing on summit night. Carry bottles upside-down so ice forms at the bottom, not the lid.', 'recommended', true),
                    $item('Hydration bladder (2–3 L) with insulated tube', '1', 'Alternative or addition to bottles. Blow water back into the bladder after each sip to stop the tube freezing.', 'optional', true),
                    $item('Small thermos', '1', 'Hot tea on a cold morning. Our guides carry a shared thermos, but your own is a luxury.', 'optional', true),
                    $item('Electrolyte powder or tablets', '1 per day', 'Replace salts lost through sweat and help flavour treated water.', 'recommended', true),
                    $item('Water purification tablets', '1 pack', 'A back-up only – the crew treats all drinking water.', 'optional'),
                    $item('Trail snacks for the climb', 'per day', 'Jerky, a few energy bars, chocolate sweets, hard candy, trail mix – foods you know you enjoy. Appetite drops at altitude.', 'recommended', true),
                    $item('Summit-night fuel', 'small bag', 'Only easily digested items: energy gels, gummies, chocolate. Avoid energy bars, fruit and nuts on summit night – they freeze hard and are tough on the stomach.', 'essential', true),
                ],
            ],
            'health' => [
                'title' => 'Health, First Aid & Medication',
                'icon' => 'heart',
                'intro' => 'Your guides carry a group first-aid kit and monitor your health daily. Your personal kit covers the small problems that otherwise grow – and any medication specific to you.',
                'tip' => 'Tell your guide about any medical condition and medication at the pre-climb briefing. Small issues – a hot spot on a heel, a mild headache – are easy to fix early.',
                'items' => [
                    $item('Prescription medication', 'full course + spare', 'Carry in your day pack in original packaging, with copies of prescriptions.', 'essential', true),
                    $item('Altitude medication (e.g. Diamox / acetazolamide)', 'as prescribed', 'Many climbers use it to aid acclimatisation. Discuss it with your doctor and do a trial dose at home.', 'recommended', true),
                    $item('Antimalarial tablets', 'as prescribed', 'Needed for the low-lying areas and safari before or after the climb. Ask your travel clinic which one suits you.', 'essential'),
                    $item('Broad-spectrum antibiotic for stomach upset', '1 course', 'Prescribed by your doctor for traveller’s diarrhoea.', 'recommended'),
                    $item('Pain relief (ibuprofen / paracetamol)', '1 pack', 'For headaches and muscle aches.', 'essential', true),
                    $item('Anti-diarrhoea and rehydration salts', '1 pack each', 'Small, light and very useful.', 'essential'),
                    $item('Blister kit', '1', 'Plasters, white athletic tape, moleskin or Compeed, liquid bandage and antibiotic ointment. Tape your toes before the summit push – protection through the long descent to the gate.', 'essential', true),
                    $item('Haemorrhoid cream', '1', 'Altitude, diet change and long descents make this a common, unspoken need.', 'recommended'),
                    $item('Eye drops (thicker / lubricating)', '1', 'Air is dusty and very dry up high; contact-lens wearers especially.', 'recommended', true),
                    $item('Insect repellent', '1', '34% DEET or 20% picaridin for the forest, Arusha and safari.', 'essential'),
                    $item('Nail clippers', '1', 'Clip your toenails before the summit – long nails bruise badly on the descent.', 'essential'),
                    $item('Personal travel and evacuation insurance', '—', 'Must cover trekking to 6,000 m and helicopter or medical evacuation. Carry your policy number.', 'essential'),
                ],
            ],
            'hygiene' => [
                'title' => 'Hygiene & Personal Care',
                'icon' => 'sparkles',
                'intro' => 'There are no showers on the mountain – you will wash with a bowl of warm water at camp. Serengeti Kingdom Adventures provides private mobile toilets at every camp.',
                'tip' => 'Wash hands with sanitiser before every meal, even when you do not feel like it. Most stomach troubles on the mountain are caught, not cooked.',
                'items' => [
                    $item('Sunscreen SPF 30+ and SPF 50+', '1 each', 'Reapply often – UV is far stronger at altitude. Zinc oxide is excellent for nose and ears on summit day.', 'essential', true),
                    $item('Lip balm with high SPF', '2', 'Lips burn and crack quickly in dry, high air.', 'essential', true),
                    $item('Hand sanitiser', '2 bottles', 'Before every meal and after every toilet stop – the best defence against stomach bugs.', 'essential', true),
                    $item('Biodegradable wet wipes', '2 packs', 'A small pack in your day pack, a large one in your duffel. Pack used wipes out.', 'essential', true),
                    $item('Toilet paper', '1 small roll', 'Provided in camp toilets and in our Land Cruisers, but carry some in a zip bag for the trail.', 'recommended', true),
                    $item('Quick-dry towel and washcloth', '1 each', 'Camping-style microfibre.', 'essential'),
                    $item('Toothbrushes and toothpaste', '2 + 1', 'A spare brush is handy if one is dropped.', 'essential'),
                    $item('Hair brush, hair ties', '—', 'Small and light.', 'essential'),
                    $item('Biodegradable liquid soap', 'small bottle', 'For hair, body and rinsing clothes.', 'optional'),
                    $item('Menstrual products', 'as needed', 'Altitude can change your cycle; bring supplies and an opaque zip bag to pack waste out.', 'recommended', true),
                    $item('Pee bottle / female urination device', '1', 'Saves a cold midnight walk to the toilet tent. Clearly label it!', 'optional'),
                ],
            ],
            'electronics' => [
                'title' => 'Electronics & Extras',
                'icon' => 'battery',
                'intro' => 'There is no electricity on the mountain. Cold drains batteries fast, so manage power carefully.',
                'tip' => 'At high camp, sleep with your phone, power bank and camera batteries inside your sleeping bag. Cold can drain a full battery overnight.',
                'items' => [
                    $item('Phone in a waterproof sleeve', '1', 'Your camera, map and music. Use airplane mode and switch off overnight to conserve power.', 'essential', true),
                    $item('Power banks', '2', 'Enough for at least two full phone charges, more for a longer route. Keep them warm in your sleeping bag.', 'essential', true),
                    $item('Camera, 30x zoom or greater', '1', 'Optional if you rely on your phone. Bring extra memory cards and batteries.', 'optional', true),
                    $item('Trekking poles (adjustable)', '1 pair', 'Save your knees on the descent and steady you on summit night. Collapse them and pack in checked luggage – not allowed in hand baggage.', 'recommended', true, true),
                    $item('Sit pad (foam)', '1', 'Light and very welcome at rest stops on cold rock.', 'optional', true),
                    $item('Journal and pens', '1', 'These are days worth recording.', 'optional'),
                    $item('Universal travel adapter', '1', 'Tanzania uses Type G (three flat pins, UK-style) and sometimes Type D, at 230V.', 'essential'),
                    $item('Power converter (if needed)', '1', 'Only for devices that are not dual voltage (100–240V). Phones and most chargers do not need one.', 'optional'),
                    $item('Rubbish bag', '1', 'Pack out wrappers and wipes. Leave the mountain cleaner than you found it.', 'recommended', true),
                ],
            ],
            'documents' => [
                'title' => 'Documents & Money',
                'icon' => 'identification',
                'intro' => 'Valuables stay off the mountain. Leave them with our Arusha office for safekeeping during the climb – you will get a receipt.',
                'tip' => 'Photograph your passport, visa, insurance policy and cards and save them to a secure cloud folder or email them to yourself before you travel.',
                'items' => [
                    $item('Passport', '1', 'Valid six months beyond departure with two blank pages. Check our Visa & Entry page before you fly.', 'essential'),
                    $item('Copies of key documents', '2 sets', 'Passport photo page, medical card, credit card and insurance details. Give one set to a fellow traveller.', 'essential'),
                    $item('Yellow fever certificate', 'if required', 'Required if you arrive from, or transit through, a yellow-fever-risk country. Check our Health page.', 'essential'),
                    $item('US dollars cash', '—', 'Clean, untorn bills, recent series only (US$100 bills with the security stripe). Many exchanges refuse older or marked notes. Bring small bills for tips.', 'essential'),
                    $item('Crew tips in labelled envelopes', '—', 'Guides, cooks and porters are tipped together at the end of the climb. We share recommended amounts with you.', 'essential'),
                    $item('ATM / Visa credit card', '1–2', 'Know your PINs, confirm international use, and tell your bank your travel dates and countries.', 'essential'),
                    $item('Passport pouch, waist pack or cross-body bag', '1', 'For cash, cards, passport, medical and insurance details while travelling.', 'essential'),
                ],
            ],
            'hotel' => [
                'title' => 'For the Hotel & After the Climb',
                'icon' => 'home',
                'intro' => 'These items stay in your locked luggage at the Arusha lodge and come with you to safari and Zanzibar.',
                'tip' => 'Pack one clean outfit, sandals and a toiletry bag together in your Arusha suitcase so your first shower after the climb is effortless.',
                'items' => [
                    $item('Flip-flops', '1 pair', 'For showers and the pool only – not for walking around town.', 'essential'),
                    $item('Comfortable walking sandals', '1 pair', 'For town and lodges. Flip-flops are tiring over distance.', 'recommended'),
                    $item('Swimsuit and cover-up', '1', 'Lodge pools and Zanzibar. Cover up away from the beach out of respect for local custom.', 'recommended'),
                    $item('Clean change of clothes', '1 set', 'Leave one in Arusha – the best feeling after the descent.', 'recommended'),
                    $item('Safari clothing in neutral colours', '—', 'Khaki, beige, olive. Avoid dark blue and black (they attract tsetse flies) and camouflage, which is prohibited in Tanzania.', 'recommended'),
                    $item('Binoculars', '1', 'For safari after your climb.', 'optional'),
                ],
            ],
        ];
    }

    /**
     * What to wear and carry on summit night.
     *
     * @return array{outfit: array<int, array{part: string, text: string}>, timeline: array<int, array{time: string, text: string}>, daypack: array<int, string>}
     */
    public static function summitNight(): array
    {
        return [
            'outfit' => [
                ['part' => 'Head', 'text' => 'Warm hat · balaclava or buff over nose · headlamp on top of hat'],
                ['part' => 'Torso – 4 layers', 'text' => 'Heavyweight thermal top → midweight fleece → heavy fleece → down or ski jacket (add the rain shell if it snows)'],
                ['part' => 'Legs – 3 layers', 'text' => 'Heavyweight thermal bottoms → fleece pants → wind/waterproof shell pants (or insulated ski pants)'],
                ['part' => 'Hands', 'text' => 'Liner gloves inside insulated mittens; spare warmers ready in a pocket'],
                ['part' => 'Feet', 'text' => 'Toes taped · clean, dry heavyweight wool socks · gaiters'],
                ['part' => 'Inside pockets', 'text' => 'Phone, spare lithium batteries, lip balm, hand warmers – kept against your body so the cold does not drain them'],
            ],
            'timeline' => [
                ['time' => '22:30', 'text' => 'Wake-up, hot drink and a light snack in camp'],
                ['time' => '23:30', 'text' => 'Depart high camp by headlamp, slow and steady'],
                ['time' => '05:30', 'text' => 'Reach the crater rim (Stella or Gilman’s Point) near sunrise'],
                ['time' => '06:30', 'text' => 'Uhuru Peak, 5,895 m – photos, then turn down'],
                ['time' => '10:00', 'text' => 'Back at high camp: rest, eat, repack'],
                ['time' => '15:00', 'text' => 'Descend to a lower camp for the night'],
            ],
            'daypack' => [
                'Two insulated water bottles, carried upside-down',
                'Small bag of gels, gummies and chocolate',
                'Spare warm layer (light down or fleece)',
                'Sunglasses – for the glare at sunrise',
                'Sunscreen and lip balm',
                'Personal medication and blister tape',
                'Toilet paper, sanitiser and a zip bag',
                'Camera or phone in an inside pocket',
            ],
        ];
    }

    /**
     * Adjusting the list for the other mountains.
     *
     * @return array<int, array{name: string, slug: string, height: string, different: string, pack: string, leave: string}>
     */
    public static function otherMountains(): array
    {
        return [
            ['name' => 'Mount Meru', 'slug' => 'mount-meru', 'height' => '4,566 m', 'different' => 'A 3–4 day hut climb from Momella Gate through Arusha National Park, usually overnighting at Miriakamba Hut and Saddle Hut. An armed park ranger walks with you, and summit day runs along an exposed, narrow crater rim to Socialist Peak.', 'pack' => 'The full Kilimanjaro list for clothing, hands and head – the summit is cold and very windy. Trekking poles and gaiters are especially useful on the steep ash and scree. A sleeping bag rated around -5°C to -10°C.', 'leave' => 'Expedition-grade insulated ski pants (fleece + shell pants is enough) and the pee bottle – huts have toilets nearby.'],
            ['name' => 'Ol Doinyo Lengai', 'slug' => 'ol-doinyo-lengai', 'height' => '2,962 m', 'different' => 'Tanzania’s active volcano, climbed through the night from the Lake Natron area to reach the crater rim at sunrise. The slope is relentlessly steep, with loose ash and rock, and Lake Natron is very hot by day.', 'pack' => 'Headlamp with fresh batteries, 3+ litres of water, gaiters, trekking poles, light gloves for scrambling, a buff or dust mask, a fleece and wind shell for the summit, and sun protection for the hot descent.', 'leave' => 'Sleeping bag (for the climb), down jacket, mittens, thermal bottoms and ski pants. Never touch lava or step near active vents.'],
            ['name' => 'Mount Hanang', 'slug' => 'mount-hanang', 'height' => '3,420 m', 'different' => 'An extinct volcano above the town of Katesh, in the heart of Datoga country, climbed as a long day hike or with one night camping, through farmland and forest to an open summit ridge.', 'pack' => 'Day pack with 3 litres of water, rain jacket, fleece, warm hat and light gloves, sun protection, poles, snacks and a headlamp. Overnight, add a sleeping bag rated around 0°C to -5°C, thermals and camp shoes.', 'leave' => 'Summit expedition gear – down jacket, mittens and ski pants are not needed. Bring modest clothing for village visits.'],
        ];
    }

    /**
     * @return array<int, array{item: string, hire: string, advice: string}>
     */
    public static function rentOrBring(): array
    {
        return [
            ['item' => 'Sleeping bag', 'hire' => 'yes', 'advice' => 'The bulkiest item. Hiring saves luggage space for safari and Zanzibar.'],
            ['item' => 'Down / ski jacket', 'hire' => 'yes', 'advice' => 'Rarely needed again at home in warm climates.'],
            ['item' => 'Insulated ski pants', 'hire' => 'yes', 'advice' => 'Or fleece pants under your shell pants.'],
            ['item' => 'Trekking poles', 'hire' => 'yes', 'advice' => 'Saves packing them in checked luggage.'],
            ['item' => 'Gaiters', 'hire' => 'yes', 'advice' => 'Fitted at the gear check in Arusha.'],
            ['item' => 'Mittens / summit gloves', 'hire' => 'yes', 'advice' => 'Bring your own liners for hygiene and fit.'],
            ['item' => 'Duffel bag & day pack', 'hire' => 'yes', 'advice' => 'Your own day pack is more comfortable if you have trained with it.'],
            ['item' => 'Sunglasses', 'hire' => 'yes', 'advice' => 'Category 3–4 mountain glasses.'],
            ['item' => 'Hiking boots', 'hire' => 'possible', 'advice' => 'We strongly recommend your own, well broken-in boots.'],
            ['item' => 'Socks, base layers, liners', 'hire' => 'no', 'advice' => 'Bring your own – for hygiene and comfort.'],
        ];
    }

    /**
     * @return array<int, array{when: string, tasks: array<int, string>}>
     */
    public static function timeline(): array
    {
        return [
            ['when' => '3 months', 'tasks' => ['Book your climb and flights', 'Buy travel insurance covering trekking to 6,000 m and evacuation', 'Visit a travel clinic: vaccinations, antimalarials, altitude medication', 'Start training: long hikes with a loaded day pack, stairs, cardio']],
            ['when' => '8 weeks', 'tasks' => ['Buy or confirm boots and start breaking them in', 'List what you will hire in Arusha and tell us', 'Test your layers, day pack and headlamp on a long hike']],
            ['when' => '4 weeks', 'tasks' => ['Check passport validity and visa requirements', 'Collect prescriptions and fill your first-aid kit', 'Tell your bank your travel dates and countries', 'Get clean, recent US$ bills, including small notes for tips']],
            ['when' => '1 week', 'tasks' => ['Lay out every item and tick the checklist', 'Pack the duffel in dry bags and weigh it', 'Charge power banks; buy fresh lithium batteries', 'Clip your toenails']],
            ['when' => 'In Arusha', 'tasks' => ['Attend the pre-climb briefing and gear check with your guide', 'Collect hire gear and try it on', 'Hand valuables to our office and get your receipt', 'Leave your suitcase in locked lodge storage']],
        ];
    }

    /**
     * @return array<int, array{question: string, answer: string}>
     */
    public static function faqs(): array
    {
        return [
            ['question' => 'How cold does it get on Kilimanjaro?', 'answer' => 'Lower camps sit around 5–15°C at night. High camps on Kilimanjaro fall below freezing, and summit night ranges from about -7°C to -20°C with wind chill.'],
            ['question' => 'Who carries my bags?', 'answer' => 'Your porter carries your duffel (max 32 lb / 14.5 kg). You carry only your day pack, typically 5–8 kg.'],
            ['question' => 'Can I charge my phone on the mountain?', 'answer' => 'No – there are no power outlets. Bring at least two power banks, keep them warm in your sleeping bag and use airplane mode.'],
            ['question' => 'Is the drinking water safe?', 'answer' => 'Yes. Our crew collects, boils and treats water daily. You simply refill your bottles each morning and evening.'],
            ['question' => 'Do I need to bring food?', 'answer' => 'No. All meals are cooked by our mountain chef. Bring only personal snacks and summit-night gels or sweets.'],
            ['question' => 'What about toilets?', 'answer' => 'Serengeti Kingdom Adventures provides private mobile toilets at camp. Carry a little toilet paper and a zip bag for the trail.'],
            ['question' => 'Can I wash my clothes?', 'answer' => 'Not really – things do not dry at altitude. Pack enough socks and underwear; lodges offer laundry after the climb.'],
            ['question' => 'Can I hire gear in Arusha?', 'answer' => 'Yes: sleeping bags, down jackets, ski pants, poles, gaiters, mittens, bags and sunglasses. Tell us what you would like when you book, so it is ready and fitted before your climb. Bring your own boots and base layers.'],
            ['question' => 'Do I need altitude medication?', 'answer' => 'Many climbers use acetazolamide (Diamox). It is a prescription medicine – discuss it with your doctor before you travel.'],
            ['question' => 'How should I tip?', 'answer' => 'Tips for guides, cooks and porters are given at a short ceremony at the end of the climb. We send recommended amounts with your trip documents.'],
        ];
    }

    /**
     * Every English string on the page, for checking the translations.
     *
     * @return array<int, string>
     */
    public static function strings(): array
    {
        $strings = [];
        $walk = function (mixed $value, ?string $key = null) use (&$walk, &$strings): void {
            if (is_array($value)) {
                foreach ($value as $childKey => $child) {
                    $walk($child, is_string($childKey) ? $childKey : $key);
                }

                return;
            }

            if (is_string($value) && ! in_array($key, ['icon', 'color', 'slug', 'tag', 'hire', 'time', 'value'], true) && preg_match('/[a-z]{2}/i', $value)) {
                $strings[] = $value;
            }
        };

        $walk([static::stats(), static::goldenRules(), static::zones(), static::layers(), static::whatGoesWhere(), static::sections(), static::summitNight(), static::otherMountains(), static::rentOrBring(), static::timeline(), static::faqs()]);

        return array_values(array_unique($strings));
    }
}
