VEDIT API (Laravel backend) - setup
===================================
1. Create a fresh Laravel project:
     composer create-project laravel/laravel vedit-api
     cd vedit-api
     php artisan install:api          (adds Sanctum + routes/api.php)
2. Copy everything from this overlay folder into vedit-api (say yes to overwrite
   routes/api.php and app/Models/User.php).
3. Add the lines from ENV_ADD.txt to .env, and set up your database in .env.
4. Run:  php artisan migrate --seed --seeder=PlanSeeder
   (already installed an earlier version? just run  php artisan migrate  to add the refund columns)
5. On the Paystack dashboard (use TEST mode first):
     - Create two Plans (Monthly, Yearly) and put their PLN_ codes in .env, then
       run the seeder again.
     - Set the webhook URL to  https://YOUR-DOMAIN/api/paystack/webhook
6. Refunds: follow SCHEDULE_ADD.txt so crashed jobs are closed and refunded automatically.
7. Run locally:  php artisan serve   (use ngrok to give Paystack a public URL)

ENDPOINTS
  POST /api/register  {name,email,password}     -> token + trial credits
  POST /api/login     {email,password}          -> token
  GET  /api/plans
  GET  /api/me                                   (Bearer token)
  POST /api/checkout  {plan_code}                -> checkout_url
  POST /api/jobs/start                           -> job_id (costs 1 credit)
  POST /api/agent/step {job_id,system,messages,tools}  -> AI reply (proxy)
  POST /api/jobs/{id}/finish {status: done|failed, reason?}  -> {refunded, credits}
  POST /api/paystack/webhook                     (Paystack only)

NOTES
  - Placeholder prices are in database/seeders/PlanSeeder.php. Set your own.
  - Credits from monthly/yearly plans do not expire in this version.
  - Always go live only after testing a full payment in Paystack TEST mode.
  - REFUNDS: a failed job returns its 1 credit automatically, unless the AI already reached
    its "finish" step, or the user hit MAX_REFUNDS_PER_DAY (default 3). Jobs the app never
    reports on (crash) are closed and refunded after STALE_JOB_MINUTES (default 60).
