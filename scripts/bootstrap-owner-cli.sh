(
    set -e
    cd /home/howy8856/eloasis-team
    IFS= read -r -p "Nama Owner: " OASIS_BOOTSTRAP_NAME
    IFS= read -r -p "Email login: " OASIS_BOOTSTRAP_EMAIL
    IFS= read -r -s -p "Password Owner: " OASIS_BOOTSTRAP_PASSWORD
    printf '\n'
    IFS= read -r -s -p "Ulangi password: " OASIS_BOOTSTRAP_CONFIRM
    printf '\n'
    export OASIS_BOOTSTRAP_NAME OASIS_BOOTSTRAP_EMAIL OASIS_BOOTSTRAP_PASSWORD OASIS_BOOTSTRAP_CONFIRM
    php -r '
require "vendor/autoload.php";
$app = require "bootstrap/app.php";
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
try {
if (\App\Models\User::query()->exists()) {
    throw new \RuntimeException("Sudah ada akun. Setup awal dihentikan.");
}
$data = [
    "name" => trim((string) getenv("OASIS_BOOTSTRAP_NAME")),
    "email" => strtolower(trim((string) getenv("OASIS_BOOTSTRAP_EMAIL"))),
    "password" => (string) getenv("OASIS_BOOTSTRAP_PASSWORD"),
    "password_confirmation" => (string) getenv("OASIS_BOOTSTRAP_CONFIRM"),
];
\Illuminate\Support\Facades\Validator::make($data, [
    "name" => ["required", "string", "max:100"],
    "email" => ["required", "email", "max:255", "unique:users,email"],
    "password" => ["required", "confirmed", \Illuminate\Validation\Rules\Password::defaults()],
])->validate();
\Illuminate\Support\Facades\DB::transaction(function () use ($data) {
    $user = \App\Models\User::create([
        "name" => $data["name"], "email" => $data["email"],
        "password" => $data["password"], "is_active" => true,
    ]);
    $user->forceFill(["email_verified_at" => now()])->save();
    app(\App\Actions\Users\SaveUser::class)->handle($user, [
        "name" => $data["name"], "username" => $user->username, "email" => $data["email"],
        "phone" => null, "role" => "owner", "password" => null,
    ], $user);
});
echo "Akun Owner berhasil dibuat.".PHP_EOL;

} catch (\Illuminate\Validation\ValidationException $error) {
    foreach ($error->validator->errors()->all() as $message) {
        fwrite(STDERR, $message.PHP_EOL);
    }
    exit(1);
} catch (\Throwable $error) {
    $message = $error->getMessage() === "Sudah ada akun. Setup awal dihentikan."
        ? $error->getMessage()
        : "Setup Owner gagal: ".get_class($error);
    fwrite(STDERR, $message.PHP_EOL);
    exit(1);
}
'
)
