# To-Do
A to-do list made using php and SQL.

Folder structure:
todo-app/                        ← Root
├── public/                      ← Apache/Nginx DocumentRoot
│   ├── index.php                ← Single entry point (front controller) — routes everything
│   ├── .htaccess                ← Apache rewrites
│   ├── assets/                  ← Static files
│   │   ├── css/
│   │   │   └── style.css
│   │   ├── js/
│   │   │   └── app.js
│   │   └── images/
│   └── favicon.ico
│
├── src/                         ← All your application source code
│   ├── Controllers/             ← Handle requests, call models, render views
│   │   ├── AuthController.php
│   │   ├── TaskController.php
│   │   └── HomeController.php   
│   ├── Models/                  ← Database interaction logic
│   │   ├── User.php
│   │   └── Task.php
│   ├── Views/                   ← PHP templates
│   │   ├── layouts/
│   │   │   └── main.php         ← Shared header/footer/layout
│   │   ├── auth/
│   │   │   ├── login.php
│   │   │   └── register.php
│   │   ├── tasks/
│   │   │   ├── index.php        ← List tasks
│   │   │   ├── create.php
│   │   │   └── edit.php
│   │   └── partials/            ← Reusable snippets
│   │       └── navbar.php
│   ├── Core/                    ← Framework-like helpers & base classes
│   │   ├── Database.php         ← PDO wrapper / connection
│   │   ├── Controller.php       ← Base controller
│   │   ├── Router.php           ← Simple custom router 
│   │   └── Request.php          ← Helper for $_GET/$_POST 
│   └── Helpers/                 ← Utility functions
│       └── functions.php
│
├── config/                      ← Configuration files
│   └── app.php                  ← App settings 
│
├── .env                         ← Database creds
├── .env.example                 ← Template
├── .gitignore                   ← Exclusions
├── composer.json                ← For dependencies (dotenv, etc.)
├── composer.lock
└── README.md                    ← Setup instructions
