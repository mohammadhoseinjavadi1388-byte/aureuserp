<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Validation Language Lines
    |--------------------------------------------------------------------------
    |
    | The following language lines contain the default error messages used by
    | the validator class. Some of these rules have multiple versions such
    | as the size rules. Feel free to tweak each of these messages here.
    |
    */

    'accepted' => ':attribute باید پذیرفته شود.',
    'accepted_if' => 'وقتی :other برابر :value است، :attribute باید پذیرفته شود.',
    'active_url' => ':attribute باید یک نشانی اینترنتی معتبر باشد.',
    'after' => ':attribute باید تاریخی بعد از :date باشد.',
    'after_or_equal' => ':attribute باید تاریخی برابر با :date یا بعد از آن باشد.',
    'alpha' => ':attribute فقط می‌تواند حروف داشته باشد.',
    'alpha_dash' => ':attribute فقط می‌تواند حروف، عدد، خط تیره و زیرخط داشته باشد.',
    'alpha_num' => ':attribute فقط می‌تواند حروف و عدد داشته باشد.',
    'any_of' => ':attribute معتبر نیست.',
    'array' => ':attribute باید یک آرایه باشد.',
    'array_keys' => ':attribute فقط می‌تواند این کلیدها را داشته باشد: :values.',
    'ascii' => ':attribute فقط می‌تواند حروف، عدد و نمادهای تک‌بایتی داشته باشد.',
    'base64' => ':attribute باید یک رشتهٔ Base64 معتبر باشد.',
    'before' => ':attribute باید تاریخی قبل از :date باشد.',
    'before_or_equal' => ':attribute باید تاریخی برابر با :date یا قبل از آن باشد.',
    'between' => [
        'array' => ':attribute باید بین :min تا :max مورد داشته باشد.',
        'file' => 'حجم :attribute باید بین :min تا :max کیلوبایت باشد.',
        'numeric' => ':attribute باید بین :min تا :max باشد.',
        'string' => ':attribute باید بین :min تا :max کاراکتر باشد.',
    ],
    'boolean' => ':attribute باید درست یا نادرست باشد.',
    'can' => 'مقدار :attribute مجاز نیست.',
    'confirmed' => ':attribute با تکرار آن یکسان نیست.',
    'contains' => ':attribute یکی از مقدارهای الزامی را ندارد.',
    'current_password' => 'رمز عبور درست نیست.',
    'date' => ':attribute باید یک تاریخ معتبر باشد.',
    'date_equals' => ':attribute باید تاریخی برابر با :date باشد.',
    'date_format' => ':attribute باید با قالب :format مطابقت داشته باشد.',
    'decimal' => ':attribute باید :decimal رقم اعشار داشته باشد.',
    'declined' => ':attribute باید رد شود.',
    'declined_if' => 'وقتی :other برابر :value است، :attribute باید رد شود.',
    'different' => ':attribute و :other باید با هم فرق داشته باشند.',
    'digits' => ':attribute باید :digits رقم باشد.',
    'digits_between' => ':attribute باید بین :min تا :max رقم باشد.',
    'dimensions' => 'ابعاد تصویر :attribute معتبر نیست.',
    'distinct' => ':attribute مقدار تکراری دارد.',
    'doesnt_contain' => ':attribute نباید هیچ‌یک از این موارد را داشته باشد: :values.',
    'doesnt_end_with' => ':attribute نباید با یکی از این موارد تمام شود: :values.',
    'doesnt_start_with' => ':attribute نباید با یکی از این موارد شروع شود: :values.',
    'email' => ':attribute باید یک نشانی ایمیل معتبر باشد.',
    'encoding' => ':attribute باید با کدگذاری :encoding باشد.',
    'ends_with' => ':attribute باید با یکی از این موارد تمام شود: :values.',
    'enum' => ':attribute انتخاب‌شده معتبر نیست.',
    'exists' => ':attribute انتخاب‌شده معتبر نیست.',
    'extensions' => ':attribute باید یکی از این پسوندها را داشته باشد: :values.',
    'file' => ':attribute باید یک فایل باشد.',
    'filled' => ':attribute باید مقدار داشته باشد.',
    'gt' => [
        'array' => ':attribute باید بیش از :value مورد داشته باشد.',
        'file' => 'حجم :attribute باید بیشتر از :value کیلوبایت باشد.',
        'numeric' => ':attribute باید بیشتر از :value باشد.',
        'string' => ':attribute باید بیشتر از :value کاراکتر باشد.',
    ],
    'gte' => [
        'array' => ':attribute باید :value مورد یا بیشتر داشته باشد.',
        'file' => 'حجم :attribute باید :value کیلوبایت یا بیشتر باشد.',
        'numeric' => ':attribute باید :value یا بیشتر باشد.',
        'string' => ':attribute باید :value کاراکتر یا بیشتر باشد.',
    ],
    'hex_color' => ':attribute باید یک کد رنگ هگزادسیمال معتبر باشد.',
    'image' => ':attribute باید یک تصویر باشد.',
    'in' => ':attribute انتخاب‌شده معتبر نیست.',
    'in_array' => ':attribute باید در :other وجود داشته باشد.',
    'in_array_keys' => ':attribute باید دست‌کم یکی از این کلیدها را داشته باشد: :values.',
    'integer' => ':attribute باید یک عدد صحیح باشد.',
    'ip' => ':attribute باید یک نشانی IP معتبر باشد.',
    'ipv4' => ':attribute باید یک نشانی IPv4 معتبر باشد.',
    'ipv6' => ':attribute باید یک نشانی IPv6 معتبر باشد.',
    'json' => ':attribute باید یک رشتهٔ JSON معتبر باشد.',
    'list' => ':attribute باید یک فهرست باشد.',
    'lowercase' => ':attribute باید با حروف کوچک باشد.',
    'lt' => [
        'array' => ':attribute باید کمتر از :value مورد داشته باشد.',
        'file' => 'حجم :attribute باید کمتر از :value کیلوبایت باشد.',
        'numeric' => ':attribute باید کمتر از :value باشد.',
        'string' => ':attribute باید کمتر از :value کاراکتر باشد.',
    ],
    'lte' => [
        'array' => ':attribute نباید بیش از :value مورد داشته باشد.',
        'file' => 'حجم :attribute باید :value کیلوبایت یا کمتر باشد.',
        'numeric' => ':attribute باید :value یا کمتر باشد.',
        'string' => ':attribute باید :value کاراکتر یا کمتر باشد.',
    ],
    'mac_address' => ':attribute باید یک نشانی MAC معتبر باشد.',
    'max' => [
        'array' => ':attribute نباید بیش از :max مورد داشته باشد.',
        'file' => 'حجم :attribute نباید بیشتر از :max کیلوبایت باشد.',
        'numeric' => ':attribute نباید بیشتر از :max باشد.',
        'string' => ':attribute نباید بیشتر از :max کاراکتر باشد.',
    ],
    'max_digits' => ':attribute نباید بیش از :max رقم داشته باشد.',
    'mimes' => ':attribute باید فایلی از این نوع‌ها باشد: :values.',
    'mimetypes' => ':attribute باید فایلی از این نوع‌ها باشد: :values.',
    'min' => [
        'array' => ':attribute باید دست‌کم :min مورد داشته باشد.',
        'file' => 'حجم :attribute باید دست‌کم :min کیلوبایت باشد.',
        'numeric' => ':attribute باید دست‌کم :min باشد.',
        'string' => ':attribute باید دست‌کم :min کاراکتر باشد.',
    ],
    'min_digits' => ':attribute باید دست‌کم :min رقم داشته باشد.',
    'missing' => ':attribute نباید وجود داشته باشد.',
    'missing_if' => 'وقتی :other برابر :value است، :attribute نباید وجود داشته باشد.',
    'missing_unless' => ':attribute نباید وجود داشته باشد، مگر اینکه :other برابر :value باشد.',
    'missing_with' => 'وقتی :values وجود دارد، :attribute نباید وجود داشته باشد.',
    'missing_with_all' => 'وقتی :values وجود دارند، :attribute نباید وجود داشته باشد.',
    'multiple_of' => ':attribute باید مضربی از :value باشد.',
    'not_in' => ':attribute انتخاب‌شده معتبر نیست.',
    'not_regex' => 'قالب :attribute معتبر نیست.',
    'numeric' => ':attribute باید یک عدد باشد.',
    'password' => [
        'letters' => ':attribute باید دست‌کم یک حرف داشته باشد.',
        'mixed' => ':attribute باید دست‌کم یک حرف بزرگ و یک حرف کوچک داشته باشد.',
        'numbers' => ':attribute باید دست‌کم یک عدد داشته باشد.',
        'symbols' => ':attribute باید دست‌کم یک نماد داشته باشد.',
        'uncompromised' => 'این :attribute در یک نشت اطلاعات دیده شده است. لطفاً :attribute دیگری انتخاب کنید.',
    ],
    'present' => ':attribute باید وجود داشته باشد.',
    'present_if' => 'وقتی :other برابر :value است، :attribute باید وجود داشته باشد.',
    'present_unless' => ':attribute باید وجود داشته باشد، مگر اینکه :other برابر :value باشد.',
    'present_with' => 'وقتی :values وجود دارد، :attribute هم باید وجود داشته باشد.',
    'present_with_all' => 'وقتی :values وجود دارند، :attribute هم باید وجود داشته باشد.',
    'prohibited' => 'وارد کردن :attribute مجاز نیست.',
    'prohibited_if' => 'وقتی :other برابر :value است، وارد کردن :attribute مجاز نیست.',
    'prohibited_if_accepted' => 'وقتی :other پذیرفته شده است، وارد کردن :attribute مجاز نیست.',
    'prohibited_if_declined' => 'وقتی :other رد شده است، وارد کردن :attribute مجاز نیست.',
    'prohibited_unless' => 'وارد کردن :attribute مجاز نیست، مگر اینکه :other یکی از این موارد باشد: :values.',
    'prohibits' => 'وقتی :attribute وارد شده است، :other نباید وارد شود.',
    'regex' => 'قالب :attribute معتبر نیست.',
    'required' => ':attribute الزامی است.',
    'required_array_keys' => ':attribute باید برای این موارد مقدار داشته باشد: :values.',
    'required_if' => 'وقتی :other برابر :value است، :attribute الزامی است.',
    'required_if_accepted' => 'وقتی :other پذیرفته شده است، :attribute الزامی است.',
    'required_if_declined' => 'وقتی :other رد شده است، :attribute الزامی است.',
    'required_unless' => ':attribute الزامی است، مگر اینکه :other یکی از این موارد باشد: :values.',
    'required_with' => 'وقتی :values وارد شده است، :attribute الزامی است.',
    'required_with_all' => 'وقتی :values وارد شده‌اند، :attribute الزامی است.',
    'required_without' => 'وقتی :values وارد نشده است، :attribute الزامی است.',
    'required_without_all' => 'وقتی هیچ‌یک از :values وارد نشده است، :attribute الزامی است.',
    'same' => ':attribute باید با :other یکسان باشد.',
    'size' => [
        'array' => ':attribute باید :size مورد داشته باشد.',
        'file' => 'حجم :attribute باید :size کیلوبایت باشد.',
        'numeric' => ':attribute باید :size باشد.',
        'string' => ':attribute باید :size کاراکتر باشد.',
    ],
    'starts_with' => ':attribute باید با یکی از این موارد شروع شود: :values.',
    'string' => ':attribute باید متن باشد.',
    'timezone' => ':attribute باید یک منطقهٔ زمانی معتبر باشد.',
    'unique' => 'این :attribute قبلاً ثبت شده است.',
    'uploaded' => 'بارگذاری :attribute انجام نشد.',
    'uppercase' => ':attribute باید با حروف بزرگ باشد.',
    'url' => ':attribute باید یک نشانی اینترنتی معتبر باشد.',
    'ulid' => ':attribute باید یک ULID معتبر باشد.',
    'uuid' => ':attribute باید یک UUID معتبر باشد.',

    /*
    |--------------------------------------------------------------------------
    | Custom Validation Language Lines
    |--------------------------------------------------------------------------
    |
    | Here you may specify custom validation messages for attributes using the
    | convention "attribute.rule" to name the lines. This makes it quick to
    | specify a specific custom language line for a given attribute rule.
    |
    */

    'custom' => [
        'attribute-name' => [
            'rule-name' => 'پیام سفارشی',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Custom Validation Attributes
    |--------------------------------------------------------------------------
    |
    | The following language lines are used to swap our attribute placeholder
    | with something more reader friendly such as "E-Mail Address" instead
    | of "email". This simply helps us make our message more expressive.
    |
    */

    'attributes' => [],

];
