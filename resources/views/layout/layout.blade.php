<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $subject ?? config('app.name') }}</title>
    <style>
        body {
            background-color: #f4f4f4;
            margin: 0;
            padding: 0;
            font-family: 'Arial', sans-serif;
        }

        .container {
            width: 100%;
            max-width: 600px;
            margin: 30px auto;
            background-color: #ffffff;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }

        .header {
            text-align: center;
            background-color: #007bff;
            color: white;
            padding: 20px;
        }

        .header img {
            width: 150px;
            height: auto;
        }

        .content {
            padding: 30px;
            color: #333;
            line-height: 1.6;
        }

        .content h2 {
            margin: 0 0 15px;
            font-size: 24px;
            color: #007bff;
        }

        .content h3 {
            margin: 10px 0;
            font-size: 16px;
            font-weight: normal;
        }

        .content .btn {
            display: inline-block;
            background-color: #007bff;
            color: white;
            text-decoration: none;
            padding: 12px 20px;
            border-radius: 5px;
            font-weight: bold;
            font-size: 16px;
            margin: 20px 0;
        }

        .content .btn:hover {
            background-color: #0056b3;
        }

        .footer {
            text-align: center;
            background-color: #f4f4f4;
            color: #666;
            padding: 15px;
            font-size: 12px;
        }

        .footer p {
            margin: 0;
        }

        @media only screen and (max-width: 600px) {
            .content {
                padding: 20px;
            }

            .content h2 {
                font-size: 20px;
            }

            .content .btn {
                font-size: 14px;
                padding: 10px 15px;
            }
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="header">
        </div>
        <div class="content">
            @yield('content')
        </div>
        <div class="footer">
            <p>&copy; {{ date('Y') }} {{ config('app.name') }}. All rights reserved.</p>           
        </div>
    </div>
</body>

</html>
