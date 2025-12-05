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

To generate the Swagger documentation file (usually swagger.json or swagger.yaml) by running:

- $php artisan l5-swagger:generate

To access your API documentation in a web browser by navigating to:

- /api/documentation