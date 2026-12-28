<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>প্রথম Admin Setup · {{ $shopName }}</title>
    <style>
        *{box-sizing:border-box;margin:0;padding:0}
        body{min-height:100vh;display:grid;place-items:center;padding:24px;background:#f6f7f4;color:#232930;font-family:system-ui,-apple-system,"Segoe UI",Roboto,"Noto Sans Bengali",sans-serif}
        .box{width:100%;max-width:460px;background:#fff;border-radius:16px;padding:32px 28px;box-shadow:0 1px 4px rgba(0,0,0,.08)}
        h1{font-size:20px;margin-bottom:6px}
        p.lead{color:#646464;font-size:14px;line-height:1.6;margin-bottom:20px}
        label{display:block;font-size:13px;font-weight:600;margin-bottom:6px}
        input{width:100%;padding:11px 12px;border:1px solid #d8d8d3;border-radius:10px;font:inherit;font-size:15px;background:#fff}
        input:focus{outline:2px solid #17583f33;border-color:#17583f}
        .field{margin-bottom:16px}
        .err{color:#b42318;font-size:12.5px;margin-top:6px}
        .hint{color:#8a8a85;font-size:12px;margin-top:6px}
        button{width:100%;padding:12px 16px;border:0;border-radius:10px;background:#17583f;color:#fff;font:inherit;font-weight:600;font-size:15px;cursor:pointer}
        button:hover{background:#12452f}
        .note{margin-top:18px;padding:12px 14px;border-radius:10px;background:#fdf6e7;color:#7a5a12;font-size:12.5px;line-height:1.6}
        .ok{margin-top:18px;padding:12px 14px;border-radius:10px;background:#eaf5ef;color:#155d3b;font-size:13px}
        ul.errors{margin:0 0 16px;padding:12px 14px 12px 30px;border-radius:10px;background:#fdecea;color:#b42318;font-size:13px}
    </style>
</head>
<body>
<main class="box">
    <h1>প্রথম Admin অ্যাকাউন্ট তৈরি করুন</h1>
    <p class="lead">{{ $shopName }}-এর owner (Super Admin) অ্যাকাউন্ট। পাসওয়ার্ড আপনি এখানেই সেট করবেন — কোথাও পাঠাতে হবে না।</p>

    @if (session('status'))
        <div class="ok">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <ul class="errors">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif

    <form method="POST" action="{{ url('first-admin/'.$token) }}" autocomplete="off">
        @csrf
        <div class="field">
            <label for="name">আপনার নাম</label>
            <input id="name" name="name" type="text" value="{{ old('name', 'Maruf Salauddin') }}" required maxlength="80" autocomplete="name">
            @error('name')<p class="err">{{ $message }}</p>@enderror
        </div>

        <div class="field">
            <label for="email">Admin Email</label>
            <input id="email" name="email" type="email" value="{{ old('email', $defaultEmail) }}" required maxlength="190" autocomplete="username">
            <p class="hint">এই email দিয়ে আপনি admin panel-এ সাইন ইন করবেন।</p>
            @error('email')<p class="err">{{ $message }}</p>@enderror
        </div>

        <div class="field">
            <label for="password">পাসওয়ার্ড</label>
            <input id="password" name="password" type="password" required autocomplete="new-password">
            <p class="hint">কমপক্ষে ১২ অক্ষর, ছোট ও বড় হাতের অক্ষর এবং সংখ্যা মিশিয়ে দিন।</p>
            @error('password')<p class="err">{{ $message }}</p>@enderror
        </div>

        <div class="field">
            <label for="password_confirmation">পাসওয়ার্ড আবার লিখুন</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password">
        </div>

        <button type="submit">Owner অ্যাকাউন্ট তৈরি করুন</button>
    </form>

    <p class="note">
        এই লিংকটি একবারই কাজ করে: owner অ্যাকাউন্ট তৈরি হওয়ার সাথে সাথেই এটি বন্ধ হয়ে যাবে।
        ডেমো অ্যাকাউন্ট বা ডিফল্ট পাসওয়ার্ড কোথাও রাখা হয় না।
    </p>
</main>
</body>
</html>
