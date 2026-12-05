
<?php

// Set HTTP 404 status
http_response_code(404);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>404 - Page Not Found</title>

    <style>

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: Arial, sans-serif;

            background: linear-gradient(
                135deg,
                #fce7f3,
                #ede9fe,
                #ddd6fe
            );

            padding: 20px;
        }

        .error-container {
            width: 100%;
            max-width: 550px;
            padding: 50px 30px;
            text-align: center;

            background: rgba(255,255,255,0.75);

            border: 1px solid rgba(255,255,255,0.8);

            border-radius: 25px;

            box-shadow: 0 15px 40px rgba(100,70,150,0.12);
        }

        .error-icon {
            font-size: 75px;
            margin-bottom: 15px;
        }

        .error-code {
            font-size: 90px;
            font-weight: bold;
            color: #8b5cf6;
        }

        h2 {
            color: #4c1d95;
            margin: 15px 0;
        }

        p {
            color: #6b6480;
            line-height: 1.7;
            margin-bottom: 25px;
        }

        .home-btn {
            display: inline-block;
            padding: 13px 28px;

            background: #8b5cf6;
            color: white;

            text-decoration: none;
            font-weight: bold;

            border-radius: 12px;

            transition: 0.3s;
        }

        .home-btn:hover {
            background: #6d28d9;
            transform: translateY(-2px);
        }

        .error-footer {
            margin-top: 30px;
            font-size: 13px;
            color: #9b8bb8;
        }

    </style>

</head>

<body>

    <div class="error-container">

        <div class="error-icon">
            📔
        </div>

        <h1 class="error-code">
            404
        </h1>

        <h2>Oops! Page Not Found</h2>

        <p>
            The page you are looking for might have been
            removed, renamed, or is temporarily unavailable.
        </p>

        <a href="/personal_notes/" class="home-btn">
            ✿ Back to Home
        </a>

        <div class="error-footer">
            Made with ♥ for your thoughts.
        </div>

    </div>

</body>

</html>
