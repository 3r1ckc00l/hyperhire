## How To Run

To running this web application, please follow this CLI:

- Clone this repository (ex. $git clone repo_url)
- $composer install
- $cp .env.example .env
- $php artisan migrate:fresh --seed
- $php artisan storage:link
- $php artisan serve

If there is an error when running one of the step, please running again the process from begining.


## Swagger UI

To generate the Swagger documentation file (usually swagger.json or swagger.yaml) by running CLI:

- $php artisan l5-swagger:generate

To access your API documentation in the web browser by added this URL:

- /api/documentation (ex. http://127.0.0.1:8000/api/documentation)


## Generate a test Token

To access the API request, you needed to generate Token for Auth process by running CLI:

- $php artisan tinker
- >> $u = App\Models\User::first() ?: App\Models\User::factory()->create(['email' => 'test@example.com']);
- >> $u->createToken('test')->plainTextToken;

Or

- Using Postman (POST) http://127.0.0.1:8000/api/register
- Submit a new user with this Json body
{
    "name": "Anton",
    "email": "anton@example.com",
    "password": "password",
    "password_confirmation": "password"
}

- Then access user login to get Token for API Auth (POST) http://127.0.0.1:8000/api/login
- Submit login a new user with this Json body
{
    "email": "anton@example.com",
    "password": "password"
}

- Get a Token on result data and copy-paste to all of your HEADER API request Auth Bearer Token


## Scheduler Running

To running scheduler email use this CLI:

- Check & Running manual of Console Commands build with this command : $php artisan people:check-popular
- Running auto scheduler process with Crontab or using manual with : $php artisan schedule:run
- You can also check the schedule list by : $php artisan schedule:list