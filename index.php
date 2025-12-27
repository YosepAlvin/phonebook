<?php
// Set Timezone for Indonesia
date_default_timezone_set('Asia/Jakarta');

// Routing for PHP built-in server
if (php_sapi_name() == 'cli-server') {
    $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if ($path !== '/' && file_exists(__DIR__ . $path) && !str_ends_with($path, '.php')) {
        return false;
    }
}

$filename = __DIR__ . '/contacts.json';

if (!function_exists('loadData')) {
    function loadData($filename) {
        if (file_exists($filename)) {
            $content = file_get_contents($filename);
            return json_decode($content, true) ?: [];
        }
        return [];
    }
}

if (!function_exists('saveData')) {
    function saveData($filename, $contacts) {
        file_put_contents($filename, json_encode($contacts, JSON_PRETTY_PRINT));
    }
}

if (isset($_GET['api'])) {
    header('Content-Type: application/json');
    $contacts = loadData($filename);
    $api = $_GET['api'];
    
    if ($api === 'list') {
        echo json_encode($contacts);
        exit;
    }
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    if ($api === 'add' || $api === 'update') {
        $new_contact = $input;
        $id = isset($new_contact['id']) && $new_contact['id'] !== '' ? (int)$new_contact['id'] : time() * 1000;
        $new_contact['id'] = $id;
        
        $found = false;
        foreach ($contacts as &$c) {
            if ((int)$c['id'] === $id) {
                $c = array_merge($c, $new_contact);
                $found = true;
                break;
            }
        }
        
        if (!$found) {
            $contacts[] = $new_contact;
        }
        
        saveData($filename, $contacts);
        echo json_encode(['status' => 'success', 'id' => $id]);
        exit;
    }
    
    if ($api === 'delete') {
        $id = (int)$_GET['id'];
        $contacts = array_values(array_filter($contacts, function($c) use ($id) {
            return (int)$c['id'] !== $id;
        }));
        saveData($filename, $contacts);
        echo json_encode(['status' => 'success']);
        exit;
    }

    if ($api === 'favorite') {
        $id = (int)$_GET['id'];
        foreach ($contacts as &$c) {
            if ((int)$c['id'] === $id) {
                $c['favorite'] = !($c['favorite'] ?? false);
                break;
            }
        }
        saveData($filename, $contacts);
        echo json_encode(['status' => 'success']);
        exit;
    }

    if ($api === 'chat') {
        $input = json_decode(file_get_contents('php://input'), true);
        $user_message = strtolower(trim($input['message'] ?? ''));
        $history = $input['history'] ?? [];
        $system_prompt = $input['system_prompt'] ?? 'Kamu adalah AI Chat Internal bernama Chatline.';
        
        // Konfigurasi OpenAI
        $api_key = 'YOUR_OPENAI_API_KEY'; 
        
        if ($api_key === 'YOUR_OPENAI_API_KEY') {
            // --- REASONING ENGINE 4.0 (GPT-4 SIMULATION) ---
            // Simulasi penalaran tingkat lanjut tanpa API Key
            
            // 1. Pre-Analysis: Ekstraksi Konteks & Memori
            $last_topic = "";
            $consecutive_short_msgs = 0;
            $history_context = array_slice($history, -5);
            foreach ($history_context as $h) {
                if (isset($h['text'])) {
                    $txt = strtolower($h['text']);
                    if (strpos($txt, 'makan') !== false) $last_topic = "makan";
                    elseif (strpos($txt, 'kerja') !== false) $last_topic = "kerja";
                    elseif (strpos($txt, 'sedih') !== false || strpos($txt, 'capek') !== false) $last_topic = "emosi";
                    
                    if (strlen($h['text']) < 10) $consecutive_short_msgs++;
                    else $consecutive_short_msgs = 0;
                }
            }

            // 2. Deteksi Waktu & Kategori
            $hour = (int)date('G');
            $time_state = ($hour >= 5 && $hour < 11) ? "pagi" : (($hour >= 11 && $hour < 15) ? "siang" : (($hour >= 15 && $hour < 18) ? "sore" : "malam"));
            
            $category = "Teman";
            if (preg_match('/Kategori:\s*(Partner|Pacar)/i', $system_prompt)) $category = "Pacar";
            elseif (preg_match('/Kategori:\s*(Work|Kerja)/i', $system_prompt)) $category = "Kerja";
            elseif (preg_match('/Kategori:\s*(Family|Keluarga)/i', $system_prompt)) $category = "Keluarga";

            // 3. Step-by-Step Reasoning (Chain of Thought Simulation)
            $reasoning_steps = [
                "Menganalisis pesan: '$user_message'",
                "Mendeteksi kategori hubungan: $category",
                "Mengecek konteks waktu: $time_state (Jam: ".date('H:i').")",
                "Mengambil memori jangka pendek..."
            ];

            // 4. Intent Scoring System
            $intents = [
                'salam' => ['halo', 'hai', 'pagi', 'siang', 'sore', 'malam', 'p', 'hey', 'assalamualaikum', 'kum', 'oy', 'halo'],
                'tanya_kabar' => ['kabar', 'gimana', 'sehat', 'how are you', 'lagi apa', 'sibuk'],
                'kerja' => ['kerja', 'tugas', 'proyek', 'kantor', 'deadline', 'meeting', 'siap', 'oke', 'laporan', 'email'],
                'makan' => ['makan', 'lapar', 'kuliner', 'restoran', 'gofood', 'kenyang', 'sarapan', 'dinner'],
                'emosi_negatif' => ['sedih', 'capek', 'lelah', 'pusing', 'stres', 'masalah', 'bete', 'kesal', 'marah', 'bad mood'],
                'gombal' => ['sayang', 'kangen', 'cinta', 'love', 'cantik', 'manis', 'ganteng', 'imut', 'gemes'],
                'identitas' => ['siapa kamu', 'nama kamu', 'ai apa', 'kamu siapa', 'robot'],
                'tanya_waktu' => ['jam berapa', 'hari apa', 'tanggal berapa', 'kapan'],
                'terima_kasih' => ['makasih', 'thx', 'thanks', 'nuhun', 'syukron'],
                'curhat' => ['jadi gini', 'tadi kan', 'aku mau cerita', 'tahu nggak', 'tadi itu']
            ];

            $detected_intent = "umum";
            $intent_score = 0;
            foreach ($intents as $intent => $keywords) {
                $score = 0;
                foreach ($keywords as $kw) {
                    if (strpos($user_message, $kw) !== false) {
                        $score++;
                    }
                }
                if ($score > $intent_score) {
                    $intent_score = $score;
                    $detected_intent = $intent;
                }
            }
            $reasoning_steps[] = "Intent terdeteksi: $detected_intent (Confidence: ".($intent_score > 0 ? "High" : "Low").")";

            // 5. Response Construction Engine
            $reply = "";
            
            // Logika Reasoning: Jika user tanya "Kenapa?" atau "Maksudnya?"
            if (strpos($user_message, 'kenapa') !== false || strpos($user_message, 'maksud') !== false) {
                $reasoning_steps[] = "User meminta klarifikasi atas pernyataan sebelumnya.";
                $clarifications = [
                    'Pacar' => "Ya karena aku sayang banget sama kamu, masa kamu gak ngerasa sih? ❤️",
                    'Teman' => "Ya emang gitu kenyataannya bro, jangan baper lah wkwk.",
                    'Kerja' => "Langkah ini diambil untuk memastikan efisiensi dan akurasi data sesuai SOP.",
                    'Keluarga' => "Karena bapak/ibu cuma mau kamu sukses dan bahagia nantinya."
                ];
                $reply = $clarifications[$category];
            } 
            // Logika Reasoning: Tanya Waktu
            elseif ($detected_intent === 'tanya_waktu') {
                $reasoning_steps[] = "User menanyakan informasi waktu/tanggal.";
                $days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
                $day = $days[date('w')];
                $date = date('d F Y');
                $time = date('H:i');
                $reply = "Sekarang hari $day, tanggal $date. Jam menunjukkan pukul $time WIB.";
            }
            // Logika Reasoning: Bot Detection (Repeated short messages)
            elseif ($consecutive_short_msgs > 3 && strlen($user_message) < 5) {
                $reasoning_steps[] = "Self-Correction: User terdeteksi mengirim pesan spam/pendek.";
                $reply = ($category === 'Pacar') ? "Sayang.. Kok balesnya gitu terus? Lagi marah ya? 🥺" : "Woi, serius dong. Jangan cuma P doang atau singkat-singkat gitu.";
            }
            else {
                // Database Respon Berbasis Reasoning yang diperluas
                $responses = [
                    'salam' => [
                        'Pacar' => ["Halo sayang! ✨ $time_state ini kamu udah makan?", "Hai manis! ❤️ Semangat ya buat hari ini, I love you!"],
                        'Teman' => ["Oi bro! $time_state ini ada agenda kemana?", "Yo! Tumben jam segini udah aktif wkwk."],
                        'Kerja' => ["Selamat $time_state. Ada laporan atau tugas yang perlu saya periksa?", "Halo, saya stand by untuk koordinasi pekerjaan hari ini."],
                        'Keluarga' => ["Halo nak, jangan lupa sholat dan makan ya.", "Iya nak, ada kabar apa hari ini?"]
                    ],
                    'tanya_kabar' => [
                        'Pacar' => ["Aku selalu bahagia kalau chat sama kamu.. Kamu sendiri gimana hari ini? ❤️", "Sehat dan ceria! Tapi bakal lebih ceria kalau ketemu kamu, hehe."],
                        'Teman' => ["Aman bro, lagi santai aja nih. Lo sendiri gimana? Masih sibuk?", "Sehat walafiat. Kapan kita mabar atau ngopi lagi?"],
                        'Kerja' => ["Kabar saya baik. Bagaimana dengan progres proyek yang sedang berjalan?", "Saya siap membantu. Apakah ada kendala teknis yang Anda hadapi?"],
                        'Keluarga' => ["Alhamdulillah baik nak. Kamu baik-baik ya di sana, jangan telat makan.", "Sehat nak. Kabari bapak/ibu kalau ada apa-apa ya."]
                    ],
                    'emosi_negatif' => [
                        'Pacar' => ["Sini cerita sayang.. Aku dengerin kok semuanya. Jangan sedih ya, ada aku di sini ❤️", "Sabar ya manis.. Istirahat dulu yuk, jangan terlalu dipaksain. Semangat! 🤍"],
                        'Teman' => ["Sabar bro, hidup emang naik turun wkwk. Mau cerita sambil ngopi?", "Jangan terlalu dipikirin, bawa santai aja. Lo pasti bisa ngelewatin ini!"],
                        'Kerja' => ["Saya mengerti tekanan kerjanya cukup tinggi. Silakan prioritaskan tugas yang paling mendesak.", "Tetap tenang, kita bisa cari solusinya bersama. Butuh bantuan apa?"],
                        'Keluarga' => ["Sabar ya nak, setiap masalah pasti ada hikmahnya. Berdoa terus ya.", "Istirahat dulu nak, kesehatan itu nomor satu. Jangan stres-stres."]
                    ],
                    'gombal' => [
                        'Pacar' => ["Ih bisa aja kamu.. Aku jadi malu nih 🥰", "Aku juga kangen banget sama kamu sayang.. Kapan ketemu? ❤️"],
                        'Teman' => ["Wkwk geli banget dah, kesambet apaan lo?", "Tumben bener, lagi ada maunya ya lo?"],
                        'Kerja' => ["Terima kasih atas apresiasinya. Mari kita kembali fokus pada agenda utama.", "Saya menghargai keramahan Anda. Ada hal lain terkait pekerjaan?"],
                        'Keluarga' => ["Bisa aja kamu nak. Belajar yang rajin ya!", "Iya nak, bapak/ibu juga sayang sama kamu."]
                    ],
                    'curhat' => [
                        'Pacar' => ["Terus-terus? Gimana ceritanya? Aku dengerin kok sayang.. 🥰", "Wah seru banget! Terus respon mereka gimana pas kamu gitu?"],
                        'Teman' => ["Gokil sih itu wkwk. Terus kelanjutannya gimana?", "Eh serius? Kok bisa gitu sih? Cerita lebih detail dong!"],
                        'Kerja' => ["Saya mengerti situasinya. Apakah ini berdampak pada jadwal kerja kita?", "Informasi yang menarik. Bagaimana rencana Anda selanjutnya?"],
                        'Keluarga' => ["Oh gitu ya nak.. Ya sudah, yang penting kamu sabar ya.", "Iya nak, bapak/ibu paham kok."]
                    ],
                    'umum' => [
                        'Pacar' => ["Ooh gitu.. Terus kelanjutannya gimana sayang? Aku selalu suka denger cerita kamu! 🥰", "Wah menarik! Aku jadi pengen tau lebih banyak, cerita lagi dong!"],
                        'Teman' => ["Wkwk gokil sih itu. Terus lu gimana selanjutnya?", "Bisa gitu ya? Baru tau gw wkwk. Emang dasarnya aneh sih."],
                        'Kerja' => ["Baik, saya mengerti poinnya. Apakah ada instruksi tambahan?", "Informasi diterima. Saya akan catat ini sebagai referensi ke depan."],
                        'Keluarga' => ["Iya nak, bapak/ibu paham. Yang penting lancar ya urusannya.", "Oh begitu.. Ya sudah, jaga diri baik-baik ya."]
                    ]
                ];

                $options = $responses[$detected_intent][$category] ?? $responses['umum'][$category];
                $reply = $options[array_rand($options)];
            }

            // 6. Reflection Step (Simulasi Self-Correction GPT-4)
            $reasoning_steps[] = "Refleksi: Memastikan gaya bahasa sesuai dengan kategori $category.";
            if ($category === 'Kerja' && (strpos($reply, 'wkwk') !== false || strpos($reply, '❤️') !== false)) {
                $reasoning_steps[] = "Self-Correction: Mengubah bahasa menjadi lebih profesional.";
                $reply = str_replace(['wkwk', '❤️', '🥰'], ['', '.', ''], $reply);
            }

            $reasoning_steps[] = "Jawaban final disusun.";

            // 7. Final Output with Metadata
            $thinking_time = strlen($reply) * 12 + 1000; 

            echo json_encode([
                'status' => 'success', 
                'reply' => $reply, 
                'local' => true,
                'thinking_time' => $thinking_time,
                'reasoning_steps' => $reasoning_steps,
                'category' => $category,
                'intent' => $detected_intent
            ]);
            exit;
        }

        $messages = [['role' => 'system', 'content' => $system_prompt]];
        foreach ($history as $h) {
            $messages[] = [
                'role' => $h['type'] === 'sent' ? 'user' : 'assistant',
                'content' => $h['text']
            ];
        }
        $messages[] = ['role' => 'user', 'content' => $user_message];

        $ch = curl_init('https://api.openai.com/v1/chat/completions');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
            'model' => 'gpt-4o-mini',
            'messages' => $messages,
            'temperature' => 0.7
        ]));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $api_key
        ]);

        $response = curl_exec($ch);
        $err = curl_error($ch);
        // curl_close($ch); // deprecated, let GC close the handle

        if ($err) {
            echo json_encode(['status' => 'error', 'message' => $err]);
        } else {
            $res_data = json_decode($response, true);
            $reply = $res_data['choices'][0]['message']['content'] ?? 'Maaf, aku tidak paham.';
            echo json_encode(['status' => 'success', 'reply' => $reply]);
        }
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Phonebook Ultra</title>
    <!-- Fonts & Icons -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            /* Default Light Mode (Clear Mood) */
            --bg: #f8fafc;
            --text: #1e293b;
            --muted-text: #64748b;
            --glass: rgba(255, 255, 255, 0.7);
            --glass-border: rgba(255, 255, 255, 0.4);
            --card-bg: rgba(255, 255, 255, 0.5);
            --card-border: rgba(255, 255, 255, 0.2);
            --primary: #6366f1;
            --primary-glow: rgba(99, 102, 241, 0.3);
            --accent: #06b6d4;
            --danger: #ef4444;
            --fav: #f59e0b;
            --input-bg: rgba(255, 255, 255, 0.8);
            --modal-bg: rgba(255, 255, 255, 0.8);
            --radius: 20px;
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        /* Dynamic Mood: Rainy/Thunder (Darker Glass) */
        body.weather-rain, body.weather-thunder {
            --glass: rgba(15, 23, 42, 0.4);
            --glass-border: rgba(255, 255, 255, 0.1);
            --text: #f8fafc;
            --muted-text: #94a3b8;
        }

        /* Dynamic Mood: Cloudy (Muted) */
        body.weather-cloudy {
            --primary: #7c3aed;
            --glass: rgba(241, 245, 249, 0.6);
        }

        body.dark-theme {
            --bg: #0f172a;
            --text: #f8fafc;
            --muted-text: #94a3b8;
            --glass: rgba(15, 23, 42, 0.7);
            --glass-border: rgba(255, 255, 255, 0.1);
            --card-bg: rgba(30, 41, 59, 0.5);
            --card-border: rgba(255, 255, 255, 0.05);
            --input-bg: rgba(30, 41, 59, 0.8);
            --modal-bg: rgba(15, 23, 42, 0.9);
            --primary: #818cf8;
            --primary-glow: rgba(129, 140, 248, 0.3);
        }

        /* Ultra Dark Mode (AMOLED) */
        body.ultra-dark {
            --bg: #000000;
            --glass: rgba(0, 0, 0, 0.8);
            --card-bg: rgba(10, 10, 10, 0.9);
            --modal-bg: #000000;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Plus Jakarta Sans', sans-serif;
            -webkit-tap-highlight-color: transparent;
        }

        body {
            background-color: var(--bg);
            color: var(--text);
            min-height: 100vh;
            overflow-x: hidden;
            transition: background-color 0.5s ease;
        }

        /* Background & Live Wallpapers */
        .bg-wallpaper {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -2;
            overflow: hidden;
            background: linear-gradient(135deg, var(--bg), var(--primary-glow));
        }

        .video-bg {
            position: absolute;
            top: 50%;
            left: 50%;
            min-width: 100%;
            min-height: 100%;
            width: auto;
            height: auto;
            transform: translate(-50%, -50%);
            object-fit: cover;
            display: none;
            opacity: 0.6;
            filter: blur(2px);
            transition: opacity 1s ease;
        }

        body.weather-clear:not(.dark-theme) .video-clouds,
        body.weather-cloudy:not(.dark-theme) .video-cloudy-day,
        body.weather-cloudy.dark-theme .video-cloudy-night,
        body.weather-rain .video-rain,
        body.weather-thunder .video-rain {
            display: block;
        }

        /* Glass Container */
        .app-container {
            max-width: 900px;
            margin: 20px auto;
            padding: 25px;
            background: var(--glass);
            backdrop-filter: blur(15px);
            border: 1px solid var(--glass-border);
            border-radius: 30px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
            min-height: calc(100vh - 40px);
            position: relative;
            z-index: 1;
            transition: var(--transition);
        }

        /* Header & Greeting */
        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 30px;
        }

        .greeting-container h1 {
            font-size: 1.8rem;
            font-weight: 800;
            background: linear-gradient(to right, var(--primary), var(--accent));
            -webkit-background-clip: text;
            background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 4px;
        }

        .greeting-container p {
            color: var(--muted-text);
            font-size: 0.95rem;
        }

        /* Controls / Filters */
        .controls-row {
            display: flex;
            gap: 15px;
            margin-bottom: 25px;
            flex-wrap: wrap;
        }

        .search-wrapper {
            flex: 1;
            position: relative;
            min-width: 280px;
        }

        .search-wrapper i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--muted-text);
        }

        .search-wrapper input {
            width: 100%;
            padding: 14px 15px 14px 45px;
            border: 1px solid var(--card-border);
            border-radius: var(--radius);
            background: var(--input-bg);
            color: var(--text);
            font-size: 1rem;
            outline: none;
            transition: var(--transition);
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }

        .search-wrapper input:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 4px var(--primary-glow);
        }

        .highlight {
            background: rgba(245, 158, 11, 0.3);
            color: #f59e0b;
            padding: 0 2px;
            border-radius: 4px;
            font-weight: 600;
        }

        /* Category Filters */
        .filters {
            display: flex;
            gap: 10px;
            overflow-x: auto;
            padding-bottom: 5px;
            scrollbar-width: none;
        }

        .filters::-webkit-scrollbar { display: none; }

        .filter-btn {
            padding: 10px 20px;
            border-radius: 50px;
            border: 1px solid var(--card-border);
            background: var(--card-bg);
            color: var(--text);
            cursor: pointer;
            white-space: nowrap;
            font-weight: 600;
            font-size: 0.9rem;
            transition: var(--transition);
        }

        .filter-btn.active {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
            box-shadow: 0 4px 12px var(--primary-glow);
        }

        /* Contact Grid */
        .contact-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 20px;
            margin-top: 10px;
        }

        /* Contact Card */
        .contact-card {
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            border-radius: 24px;
            padding: 18px;
            display: flex;
            align-items: center;
            gap: 15px;
            position: relative;
            cursor: pointer;
            transition: var(--transition);
            overflow: hidden;
            animation: slideUp 0.4s ease forwards;
        }

        @keyframes slideUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .contact-card:hover {
            transform: translateY(-5px) scale(1.02);
            background: var(--input-bg);
            border-color: var(--primary);
            box-shadow: 0 10px 20px -5px rgba(0, 0, 0, 0.1);
        }

        /* Avatar Generator */
        .avatar {
            width: 56px;
            height: 56px;
            border-radius: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 1.2rem;
            color: white;
            flex-shrink: 0;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            background: linear-gradient(135deg, var(--primary), var(--accent));
        }

        .contact-info {
            flex: 1;
            overflow: hidden;
        }

        .contact-info h3 {
            font-size: 1.05rem;
            margin-bottom: 3px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .contact-info p {
            color: var(--muted-text);
            font-size: 0.85rem;
        }

        /* Quick Actions Overlay */
        .quick-actions {
            position: absolute;
            right: -100%;
            top: 0;
            height: 100%;
            width: 60%;
            background: linear-gradient(to left, var(--primary), var(--accent));
            display: flex;
            align-items: center;
            justify-content: space-evenly;
            transition: right 0.3s ease;
            border-radius: 0 24px 24px 0;
            padding-left: 10px;
        }

        .contact-card:hover .quick-actions {
            right: 0;
        }

        .action-btn {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.2);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: var(--transition);
            border: none;
        }

        .action-btn:hover {
            background: white;
            color: var(--primary);
            transform: scale(1.1);
        }

        .fav-star {
            position: absolute;
            top: 12px;
            right: 12px;
            color: var(--fav);
            font-size: 0.9rem;
            opacity: 0.5;
            transition: var(--transition);
        }

        .fav-star.active {
            opacity: 1;
            transform: scale(1.2);
        }

        /* Modal Detail */
        .modal {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.4);
            backdrop-filter: blur(8px);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 1000;
            padding: 20px;
        }

        .modal-content {
            background: var(--modal-bg);
            width: 100%;
            max-width: 450px;
            border-radius: 30px;
            padding: 30px;
            position: relative;
            border: 1px solid var(--glass-border);
            animation: modalIn 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
        }

        @keyframes modalIn {
            from { opacity: 0; transform: scale(0.8) translateY(20px); }
            to { opacity: 1; transform: scale(1) translateY(0); }
        }

        .modal-header {
            text-align: center;
            margin-bottom: 25px;
        }

        .modal-avatar-large {
            width: 100px;
            height: 100px;
            border-radius: 35px;
            margin: 0 auto 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.5rem;
            color: white;
            box-shadow: 0 15px 30px var(--primary-glow);
        }

        .detail-item {
            margin-bottom: 15px;
            padding: 12px 15px;
            background: var(--card-bg);
            border-radius: 15px;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .detail-item i { color: var(--primary); width: 20px; text-align: center; }

        /* AI Chat Box */
        .chat-container {
            position: fixed;
            bottom: 30px;
            right: 30px;
            width: 350px;
            height: 500px;
            background: var(--modal-bg);
            backdrop-filter: blur(20px);
            border: 1px solid var(--glass-border);
            border-radius: 25px;
            display: none;
            flex-direction: column;
            z-index: 1001;
            box-shadow: 0 20px 40px rgba(0,0,0,0.3);
            animation: slideUp 0.3s ease;
        }

        .chat-header {
            padding: 15px 20px;
            background: var(--primary);
            color: white;
            border-radius: 25px 25px 0 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .chat-messages {
            flex: 1;
            padding: 15px;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .msg {
            max-width: 80%;
            padding: 10px 15px;
            border-radius: 18px;
            font-size: 0.9rem;
            line-height: 1.4;
        }

        .msg.sent {
            align-self: flex-end;
            background: var(--primary);
            color: white;
            border-bottom-right-radius: 4px;
        }

        .msg.received {
            align-self: flex-start;
            background: var(--card-bg);
            color: var(--text);
            border-bottom-left-radius: 4px;
        }

        .chat-input-area {
            padding: 15px;
            display: flex;
            gap: 10px;
        }

        .chat-input-area input {
            flex: 1;
            padding: 10px 15px;
            border-radius: 20px;
            border: 1px solid var(--card-border);
            background: var(--input-bg);
            color: var(--text);
            outline: none;
        }

        /* Widgets */
        .weather-widget {
            display: flex;
            align-items: center;
            gap: 10px;
            background: var(--card-bg);
            padding: 8px 15px;
            border-radius: 50px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        /* Rain Overlay */
        .rain-overlay {
            display: none;
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(to bottom, rgba(255,255,255,0) 0%, rgba(255,255,255,0.1) 50%, rgba(255,255,255,0) 100%);
            background-size: 2px 100%;
            pointer-events: none;
            z-index: -1;
        }

        .rain-overlay::after {
            content: '';
            position: absolute;
            top: -100%;
            left: 0;
            width: 100%;
            height: 200%;
            background-image: linear-gradient(0deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            background-size: 1px 150px;
            animation: rainFall 0.8s linear infinite;
        }

        @keyframes rainFall {
            0% { transform: translateY(0); }
            100% { transform: translateY(150px); }
        }

        body.weather-rain .rain-overlay,
        body.weather-thunder .rain-overlay {
            display: block;
        }

        /* Dynamic Clouds */
        .clouds {
            display: none;
            position: absolute;
            top: 0;
            left: 0;
            width: 200%;
            height: 100%;
            background: radial-gradient(circle at 20% 30%, rgba(255,255,255,0.2) 0%, transparent 40%),
                        radial-gradient(circle at 70% 60%, rgba(255,255,255,0.2) 0%, transparent 40%);
            filter: blur(50px);
            animation: moveClouds 60s linear infinite;
        }

        @keyframes moveClouds {
            from { transform: translateX(0); }
            to { transform: translateX(-50%); }
        }

        body.weather-cloudy .clouds,
        body.weather-clear .clouds {
            display: block;
        }

        .stars {
            display: none;
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-image: 
                radial-gradient(1px 1px at 20px 30px, #fff, rgba(0,0,0,0)),
                radial-gradient(1px 1px at 40px 70px, #fff, rgba(0,0,0,0)),
                radial-gradient(1px 1px at 50px 160px, #fff, rgba(0,0,0,0)),
                radial-gradient(1px 1px at 90px 40px, #fff, rgba(0,0,0,0)),
                radial-gradient(1px 1px at 130px 80px, #fff, rgba(0,0,0,0)),
                radial-gradient(1px 1px at 160px 120px, #fff, rgba(0,0,0,0));
            background-repeat: repeat;
            background-size: 200px 200px;
            opacity: 0.3;
            animation: twinkle 4s infinite alternate;
        }

        @keyframes twinkle {
            from { opacity: 0.2; }
            to { opacity: 0.5; }
        }

        body.dark-theme .stars,
        body.ultra-dark .stars {
            display: block;
        }

        .lightning-container {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: -1;
        }

        body.weather-thunder .lightning-container::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(255, 255, 255, 0);
            animation: thunderFlashRandom 8s infinite;
        }

        @keyframes thunderFlashRandom {
            0%, 70%, 75%, 85%, 90%, 100% { background: rgba(255, 255, 255, 0); }
            72% { background: rgba(255, 255, 255, 0.2); }
            73% { background: rgba(255, 255, 255, 0); }
            87% { background: rgba(255, 255, 255, 0.3); }
            88% { background: rgba(255, 255, 255, 0); }
        }

        /* Responsive */
        @media (max-width: 600px) {
            .app-container { margin: 0; border-radius: 0; padding: 15px; }
            .contact-grid { grid-template-columns: 1fr; }
            .chat-container { width: calc(100% - 40px); bottom: 20px; right: 20px; }
        }

        /* Weather Effects - Particles replaced by Video */
        .weather-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -1;
            pointer-events: none;
        }

        /* Weather Selector Widget */
        .weather-widget {
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            border-radius: 12px;
            padding: 4px 8px;
            display: flex;
            align-items: center;
            gap: 8px;
            color: var(--text);
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
        }

        .weather-widget select {
            background: transparent;
            border: none;
            color: var(--text);
            font-size: 0.85rem;
            font-weight: 700;
            outline: none;
            cursor: pointer;
        }

        .glass-card {
            background: var(--glass);
            backdrop-filter: blur(12px);
            border: 1px solid var(--card-border);
            border-radius: 24px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.3);
            color: var(--text);
        }

        .btn-primary {
            background-color: var(--primary);
            color: white;
            border: none;
            border-radius: 12px;
            padding: 10px 20px;
            font-weight: 700;
            transition: all 0.3s ease;
        }

        body.dark-theme .btn-primary {
            background-color: var(--primary);
            color: white;
            box-shadow: 0 4px 15px rgba(56, 189, 248, 0.3);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            filter: brightness(1.1);
            box-shadow: 0 8px 20px rgba(99, 102, 241, 0.3);
        }

        .contact-card {
            background: var(--card-bg);
            border-radius: 20px;
            padding: 16px;
            margin-bottom: 16px;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            border: 1px solid var(--card-border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            color: var(--text);
        }

        .contact-card:hover {
            transform: translateY(-5px) scale(1.01);
            border-color: var(--primary);
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }

        body.dark-theme .contact-card:hover {
            border-color: var(--primary);
            box-shadow: 0 10px 30px rgba(0,0,0,0.4);
        }

        .avatar-img {
            width: 56px;
            height: 56px;
            border-radius: 16px;
            object-fit: cover;
            border: 2px solid var(--card-border);
        }

        .text-muted {
            color: var(--muted-text) !important;
        }

        .category-pill {
            font-size: 0.7rem;
            font-weight: 800;
            padding: 4px 12px;
            border-radius: 20px;
            text-transform: uppercase;
            letter-spacing: 0.8px;
        }

        .cat-personal { background: #dcfce7; color: #166534; }
        .cat-work { background: #dbeafe; color: #1e40af; }
        .cat-family { background: #fce7f3; color: #9d174d; }
        .cat-other { background: #f1f5f9; color: #475569; }

        body.dark-theme .cat-personal { background: rgba(52, 211, 153, 0.2); color: #34d399; border: 1px solid #34d399; }
        body.dark-theme .cat-work { background: rgba(56, 189, 248, 0.2); color: #38bdf8; border: 1px solid #38bdf8; }
        body.dark-theme .cat-family { background: rgba(244, 114, 182, 0.2); color: #f472b6; border: 1px solid #f472b6; }
        body.dark-theme .cat-other { background: rgba(148, 163, 184, 0.2); color: #94a3b8; border: 1px solid #94a3b8; }

        .search-box {
            background: var(--search-bg);
            border-radius: 16px;
            border: 2px solid var(--card-border);
            padding: 12px 20px;
            transition: all 0.3s;
        }

        body.dark-theme .search-box:focus-within {
            border-color: var(--primary);
            box-shadow: 0 0 15px rgba(56, 189, 248, 0.1);
        }

        .search-box input {
            background: transparent;
            color: var(--text);
            font-weight: 500;
        }

        .search-box input::placeholder {
            color: var(--muted-text);
            opacity: 0.6;
        }

        /* Clock */
        .clock-widget {
            background: var(--card-bg);
            padding: 8px 16px;
            border-radius: 12px;
            font-weight: 800;
            font-size: 0.95rem;
            border: 1px solid var(--card-border);
            color: var(--text);
        }

        body.dark-theme .clock-widget {
            box-shadow: 0 0 10px rgba(56, 189, 248, 0.1);
        }

        /* Modal */
        .modal-content {
            background: var(--modal-bg);
            color: var(--text);
            border: 1px solid var(--card-border);
            box-shadow: 0 0 30px rgba(0,0,0,0.5);
        }

        .form-control, .form-select {
            background-color: var(--input-bg) !important;
            color: var(--text) !important;
            border: 1px solid var(--card-border) !important;
            font-weight: 500;
        }

        body.dark-theme .form-control:focus {
            border-color: var(--primary) !important;
            box-shadow: 0 0 10px rgba(56, 189, 248, 0.2) !important;
        }

        .theme-toggle {
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            color: var(--text);
        }

        body.dark-theme .theme-toggle {
            color: var(--primary);
            border-color: var(--primary);
        }

        .btn-close {
            filter: var(--btn-close-filter, none);
        }

        body.dark-theme {
            --btn-close-filter: invert(1) grayscale(100%) brightness(200%);
        }

        .clock-widget {
            background: var(--card-bg);
            padding: 8px 16px;
            border-radius: 12px;
            font-weight: 700;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
            color: var(--text);
            border: 1px solid var(--card-border);
        }

        .clock-widget i {
            color: var(--primary);
            font-size: 1rem;
        }

        #loading-bar {
            position: fixed;
            top: 0;
            left: 0;
            height: 3px;
            background: var(--primary);
            z-index: 9999;
            transition: width 0.3s ease;
            width: 0;
        }
    </style>
</head>
<body>
    <!-- Dynamic Background Layers -->
    <div class="bg-wallpaper">
        <div class="clouds"></div>
        <div class="stars"></div>
        <div class="rain-overlay"></div>
        <div class="lightning-container"></div>
    </div>
    
    <div id="loading-bar"></div>

    <div class="app-container">
        <!-- Header & Greeting -->
        <div class="header">
            <div class="greeting-container">
                <h1 id="greeting-text">Selamat Pagi!</h1>
                <p id="greeting-sub">Ada rencana menghubungi siapa hari ini?</p>
            </div>
            <div class="d-flex gap-2">
                <div class="weather-widget">
                    <i class="fa-solid fa-cloud-sun"></i>
                    <select id="weatherSelect" onchange="changeWeather(this.value)">
                        <option value="clear">Cerah</option>
                        <option value="cloudy">Berawan</option>
                        <option value="rain">Hujan</option>
                        <option value="thunder">Badai</option>
                    </select>
                </div>
                <div class="clock-widget">
                    <i class="fa-regular fa-clock"></i>
                    <span id="realtimeClock">00:00</span>
                </div>
            </div>
        </div>

        <!-- Controls -->
        <div class="controls-row">
            <div class="search-wrapper">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="text" id="searchInput" placeholder="Cari nama, nomor, atau relasi...">
            </div>
            <button class="btn-primary" onclick="openAddModal()">
                <i class="fa-solid fa-plus me-2"></i>Tambah
            </button>
            <div class="action-btn theme-toggle" onclick="toggleTheme()" style="background: var(--card-bg); color: var(--text);">
                <i class="fa-solid fa-moon"></i>
            </div>
        </div>

        <!-- Filters -->
        <div class="filters">
            <button class="filter-btn active" onclick="filterCategory('All')">Semua</button>
            <button class="filter-btn" onclick="filterCategory('Personal')">Personal</button>
            <button class="filter-btn" onclick="filterCategory('Work')">Pekerjaan</button>
            <button class="filter-btn" onclick="filterCategory('Family')">Keluarga</button>
            <button class="filter-btn" onclick="filterCategory('Other')">Lainnya</button>
        </div>

        <!-- Contact Grid -->
        <div id="contactGrid" class="contact-grid">
            <!-- Data loaded via JS -->
        </div>
    </div>

    <!-- Floating AI Button -->
    <div class="action-btn shadow-lg" onclick="window.open('chatline.html?id=ai&name=Chatline%20AI&category=Partner', '_blank')" style="position: fixed; bottom: 30px; right: 30px; width: 60px; height: 60px; border-radius: 20px; background: var(--primary); color: white; z-index: 1000; font-size: 1.5rem; display: flex; align-items: center; justify-content: center; cursor: pointer;">
        <i class="fa-solid fa-comment-dots"></i>
    </div>

    <!-- Modal Detail / Add / Edit -->
    <div id="contactModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <div id="modalAvatar" class="modal-avatar-large">?</div>
                <h2 id="modalTitle" class="fw-bold mb-1">Tambah Kontak</h2>
                <p id="modalSubtitle" class="text-muted">Lengkapi informasi di bawah</p>
            </div>
            <form id="contactForm" onsubmit="handleFormSubmit(event)">
                <input type="hidden" id="contactId">
                <div class="mb-3">
                    <input type="text" id="nameInput" class="form-control" placeholder="Nama Lengkap" required>
                </div>
                <div class="mb-3">
                    <input type="text" id="phoneInput" class="form-control" placeholder="Nomor Telepon (08xx)" required>
                </div>
                <div class="mb-4">
                    <select id="categoryInput" class="form-select">
                        <option value="Personal">Teman / Personal</option>
                        <option value="Work">Pekerjaan / Bisnis</option>
                        <option value="Family">Keluarga</option>
                        <option value="Partner">Pacar / Pasangan</option>
                        <option value="Other">Lainnya</option>
                    </select>
                </div>
                <div class="d-flex gap-2">
                    <button type="button" class="btn-primary" onclick="closeModal()" style="background: var(--card-bg); color: var(--text); flex: 1;">Batal</button>
                    <button type="submit" class="btn-primary" style="flex: 2;">Simpan Kontak</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Detail View Modal -->
    <div id="detailModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <div id="detailAvatar" class="modal-avatar-large"></div>
                <h2 id="detailName" class="fw-bold mb-1">Nama Kontak</h2>
                <p id="detailCategory" class="text-muted">Kategori</p>
            </div>
            <div class="mb-4">
                <div class="detail-item">
                    <i class="fa-solid fa-phone"></i>
                    <span id="detailPhone">08123456789</span>
                </div>
                <div class="detail-item">
                    <i class="fa-solid fa-clock-rotate-left"></i>
                    <span>Terakhir dihubungi: Baru saja</span>
                </div>
            </div>
            <div class="d-flex gap-2">
                <button class="btn-primary" onclick="closeDetail()" style="background: var(--card-bg); color: var(--text); flex: 1;">Tutup</button>
                <button id="detailChatBtn" class="btn-primary" style="flex: 1;">Mulai Chat</button>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        let allContacts = [];
        let activeChatContact = null;
        let chatHistory = [];
        let currentFilter = 'All';

        // --- Core Logic ---
        async function fetchContacts() {
            showLoading(true);
            try {
                const res = await fetch('index.php?api=list');
                const data = await res.json();
                allContacts = data;
                renderContacts();
            } catch (e) {
                console.error('Fetch failed', e);
                // Jika gagal parse JSON, kemungkinan server mengirim error HTML
                // atau file PHP itu sendiri (jika routing salah)
            }
            showLoading(false);
        }

        function renderContacts() {
            const grid = document.getElementById('contactGrid');
            grid.innerHTML = '';

            let filtered = allContacts;
            const query = document.getElementById('searchInput').value.toLowerCase();
            
            if (currentFilter !== 'All') {
                filtered = filtered.filter(c => c.category === currentFilter);
            }
            
            if (query) {
                filtered = filtered.filter(c => 
                    c.name.toLowerCase().includes(query) || 
                    c.phone.includes(query)
                );
            }

            // Sorting: Favorites first, then Alphabetical
            filtered.sort((a, b) => {
                if (a.favorite && !b.favorite) return -1;
                if (!a.favorite && b.favorite) return 1;
                return a.name.localeCompare(b.name);
            });

            if (filtered.length === 0) {
                grid.innerHTML = `
                    <div style="grid-column: 1/-1; text-align: center; padding: 50px; color: var(--muted-text);">
                        <i class="fa-solid fa-address-book fa-3x mb-3" style="opacity: 0.2;"></i>
                        <p>Tidak ada kontak ditemukan</p>
                    </div>`;
                return;
            }

            filtered.forEach((c, index) => {
                const card = document.createElement('div');
                card.className = 'contact-card';
                card.style.animationDelay = `${index * 0.05}s`;
                
                const initials = c.name.split(' ').map(n => n[0]).join('').toUpperCase().substring(0, 2);
                const isFav = c.favorite ? 'active' : '';
                
                // Escape quotes for safe HTML attributes
                const safeName = c.name.replace(/'/g, "\\'").replace(/"/g, '&quot;');
                const safeCategory = (c.category || 'Personal').replace(/'/g, "\\'").replace(/"/g, '&quot;');

                card.innerHTML = `
                    <div class="d-flex align-items-center gap-3" onclick="viewDetail(${c.id})">
                        <div class="avatar">${initials}</div>
                        <div class="contact-info">
                            <h3>${highlightText(c.name, query)}</h3>
                            <p>${c.phone}</p>
                        </div>
                    </div>
                    <i class="fa-solid fa-star fav-star ${isFav}" onclick="toggleFav(event, ${c.id})"></i>
                    <div class="quick-actions">
                        <button class="action-btn" onclick="callPhone(event, '${c.phone}')" title="Telepon"><i class="fa-solid fa-phone"></i></button>
                        <button class="action-btn" onclick="chatInternal(event, ${c.id}, '${safeName}', '${safeCategory}')" title="Chat"><i class="fa-solid fa-comment"></i></button>
                        <button class="action-btn" onclick="editContact(event, ${c.id})" title="Edit"><i class="fa-solid fa-pen"></i></button>
                        <button class="action-btn" onclick="deleteContact(event, ${c.id}, '${safeName}')" title="Hapus"><i class="fa-solid fa-trash"></i></button>
                    </div>
                `;
                grid.appendChild(card);
            });
        }

        // --- Interaction Logic ---
        function highlightText(text, query) {
            if (!query) return text;
            const regex = new RegExp(`(${query})`, 'gi');
            return text.replace(regex, '<span class="highlight">$1</span>');
        }

        async function toggleFav(e, id) {
            e.stopPropagation();
            try {
                await fetch(`index.php?api=favorite&id=${id}`);
                fetchContacts();
            } catch (e) { console.error(e); }
        }

        function filterCategory(cat) {
            currentFilter = cat;
            document.querySelectorAll('.filter-btn').forEach(btn => {
                btn.classList.toggle('active', btn.innerText === (cat === 'All' ? 'Semua' : 
                                 cat === 'Work' ? 'Pekerjaan' : 
                                 cat === 'Personal' ? 'Personal' :
                                 cat === 'Family' ? 'Keluarga' : 'Lainnya'));
            });
            renderContacts();
        }

        document.getElementById('searchInput').addEventListener('input', renderContacts);

        // --- Modal Logic ---
        function openAddModal() {
            document.getElementById('modalTitle').innerText = 'Tambah Kontak';
            document.getElementById('contactId').value = '';
            document.getElementById('contactForm').reset();
            document.getElementById('modalAvatar').innerText = '+';
            document.getElementById('contactModal').style.display = 'flex';
        }

        function editContact(e, id) {
            e.stopPropagation();
            const c = allContacts.find(item => item.id == id);
            if (!c) return;

            document.getElementById('modalTitle').innerText = 'Edit Kontak';
            document.getElementById('contactId').value = c.id;
            document.getElementById('nameInput').value = c.name;
            document.getElementById('phoneInput').value = c.phone;
            document.getElementById('categoryInput').value = c.category;
            document.getElementById('modalAvatar').innerText = c.name[0].toUpperCase();
            document.getElementById('contactModal').style.display = 'flex';
        }

        function closeModal() {
            document.getElementById('contactModal').style.display = 'none';
        }

        async function handleFormSubmit(e) {
            e.preventDefault();
            const id = document.getElementById('contactId').value;
            const data = {
                id: id,
                name: document.getElementById('nameInput').value,
                phone: document.getElementById('phoneInput').value,
                category: document.getElementById('categoryInput').value
            };

            const api = id ? 'update' : 'add';
            try {
                const res = await fetch(`index.php?api=${api}`, {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify(data)
                });
                const result = await res.json();
                if (result.status === 'success') {
                    closeModal();
                    fetchContacts();
                    Swal.fire({ icon: 'success', title: 'Berhasil!', timer: 1000, showConfirmButton: false });
                }
            } catch (e) { console.error(e); }
        }

        async function deleteContact(e, id, name) {
            e.stopPropagation();
            const result = await Swal.fire({
                title: 'Hapus Kontak?',
                text: `Yakin ingin menghapus ${name}?`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: 'var(--danger)',
                confirmButtonText: 'Ya, Hapus'
            });

            if (result.isConfirmed) {
                try {
                    await fetch(`index.php?api=delete&id=${id}`);
                    fetchContacts();
                    Swal.fire({ icon: 'success', title: 'Terhapus!', timer: 1000, showConfirmButton: false });
                } catch (e) { console.error(e); }
            }
        }

        function viewDetail(id) {
            const c = allContacts.find(item => item.id == id);
            if (!c) return;

            document.getElementById('detailName').innerText = c.name;
            document.getElementById('detailPhone').innerText = c.phone;
            document.getElementById('detailCategory').innerText = c.category;
            document.getElementById('detailAvatar').innerText = c.name[0].toUpperCase();
            document.getElementById('detailModal').style.display = 'flex';
            
            document.getElementById('detailChatBtn').onclick = (e) => {
                chatInternal(e, c.id, c.name, c.category || 'Personal');
            };
        }

        function closeDetail() {
            document.getElementById('detailModal').style.display = 'none';
        }

        // --- UI Utils ---
        function updateClock() {
            const now = new Date();
            const timeStr = now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
            document.getElementById('realtimeClock').innerText = timeStr;

            const hour = now.getHours();
            let greeting = "Selamat Malam!";
            let sub = "Istirahat sejenak dari kesibukan?";
            
            if (hour >= 5 && hour < 11) { greeting = "Selamat Pagi!"; sub = "Siap memulai hari dengan koneksi baru?"; }
            else if (hour >= 11 && hour < 15) { greeting = "Selamat Siang!"; sub = "Sudahkah kamu menghubungi rekan kerja?"; }
            else if (hour >= 15 && hour < 18) { greeting = "Selamat Sore!"; sub = "Waktunya menyapa keluarga di rumah."; }
            
            document.getElementById('greeting-text').innerText = greeting;
            document.getElementById('greeting-sub').innerText = sub;
        }

        function toggleTheme() {
            document.body.classList.toggle('dark-theme');
            const isDark = document.body.classList.contains('dark-theme');
            localStorage.setItem('theme', isDark ? 'dark' : 'light');
            document.querySelector('.theme-toggle i').className = isDark ? 'fa-solid fa-sun' : 'fa-solid fa-moon';
        }

        function changeWeather(type) {
            document.body.className = '';
            if (localStorage.getItem('theme') === 'dark') document.body.classList.add('dark-theme');
            document.body.classList.add(`weather-${type}`);
            if (type === 'thunder') document.body.classList.add('weather-rain');
            localStorage.setItem('weather', type);
        }

        function showLoading(show) {
            const bar = document.getElementById('loading-bar');
            bar.style.width = show ? '40%' : '100%';
            if (!show) setTimeout(() => bar.style.width = '0', 300);
        }

        // --- Initial Load ---
        window.onload = () => {
            const savedTheme = localStorage.getItem('theme') || 'light';
            if (savedTheme === 'dark') toggleTheme();
            
            const savedWeather = localStorage.getItem('weather') || 'clear';
            document.getElementById('weatherSelect').value = savedWeather;
            changeWeather(savedWeather);

            setInterval(updateClock, 1000);
            updateClock();
            fetchContacts();
        };

        // Modal backdrop click
        window.onclick = (e) => {
            if (e.target.className === 'modal') {
                closeModal();
                closeDetail();
            }
        };

        function callPhone(e, num) { e.stopPropagation(); window.location.href = `tel:${num}`; }
        function chatInternal(e, id, name, category) { 
            e.stopPropagation(); 
            const url = `chatline.html?id=${id}&name=${encodeURIComponent(name)}&category=${encodeURIComponent(category)}`;
            window.open(url, '_blank');
        }
    </script>
</body>
</html>
