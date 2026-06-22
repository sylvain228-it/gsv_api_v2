<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="shortcut icon" href="{{ asset('favicon.png') }}" type="image/x-icon">
    <title>Bienvenue</title>
    <style>
        body {
            margin: 0;
            font-family: Arial, sans-serif;
            height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            background: linear-gradient(135deg, #007BFF, #00C851);
            color: white;
            text-align: center;
        }

        .container {
            background: rgba(0, 0, 0, 0.4);
            padding: 40px;
            border-radius: 12px;
            max-width: 500px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
        }

        h1 {
            margin-bottom: 20px;
            font-size: 2.2rem;
        }

        p {
            margin: 10px 0;
            font-size: 1rem;
        }

        .contact {
            margin-top: 20px;
            font-size: 0.95rem;
        }
    </style>
</head>

<body>
    <div class="container">
        <h1>Bienvenue</h1>
        <h3>ETS. Le Batisseur & Industrie</h3>
        <p>Import - Export
            Vente en Gros, Demi Gros et Details
            Outillage, Plomberie, Electricité
            Serrure de Qualité, etc</p>
        <p>Merci de nous contacter.</p>

        <div class="contact">
            <p><strong>Téléphone :</strong> (+228) 90 07 12 30 / 91 21 58 11 / 98 72 84 72</p>
            <p><strong>Adresse :</strong> Lomé, Togo</p>
        </div>
    </div>
</body>

</html>
