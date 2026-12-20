<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="{{ asset('images/ua-logo.png') }}">
    <title>Privacy Notice — Supply Office | UA-TLMC</title>
    <script src="{{ versioned_asset('js/theme.js') }}"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ versioned_asset('css/privacy.css') }}">
</head>
<body>
<main class="privacy">
    <header class="privacy-header">
        <img src="{{ asset('images/ua-logo.png') }}" alt="University of Antique logo" class="privacy-logo">
        <div>
            <h1>Privacy Notice</h1>
            <p class="privacy-sub">{{ $appSettings['system_name'] }}<br>{{ $appSettings['institution'] }}</p>
        </div>
    </header>

    <p>
        The Supply Office of the University of Antique – Tario-Lim Memorial Campus uses this system to process
        Purchase Requests, Purchase Orders, inspections (IAR) and requisitions (RIS) for the CCIS department.
        This notice explains what personal information the system keeps and how it is protected, in line with
        the Data Privacy Act of 2012 (Republic Act No. 10173).
    </p>

    <h2>What we collect</h2>
    <ul>
        <li><strong>Account details:</strong> name, username, email address, role and account status.</li>
        <li><strong>Procurement records:</strong> the requests, orders, inspections and requisitions you create or act on,
            the messages you send in the request chat, and Activity Design PDFs you upload.</li>
        <li><strong>Security records:</strong> sign-in attempts (the username entered, IP address, browser and time)
            and an activity log of actions taken in the system (who, what, when and IP address).</li>
    </ul>

    <h2>Why we collect it</h2>
    <ul>
        <li>To let you sign in and to give each role the right access.</li>
        <li>To process and track supply requests from request to delivery and receipt.</li>
        <li>To keep the system secure and the Supply Office accountable for stock movements.</li>
    </ul>

    <h2>Who can see it</h2>
    <p>
        Only authorized Supply Office and CCIS users, each seeing what their role needs. The information is not
        sold or shared with outside parties, except where required by law or by the University's own audit and
        records rules.
    </p>

    <h2>How it is protected</h2>
    <ul>
        <li>Passwords are stored only in hashed form; nobody, including administrators, can read them.</li>
        <li>New passwords are checked against passwords known from public data breaches (haveibeenpwned.com).
            Only the first 5 characters of a scrambled code are sent, never the password or your name.</li>
        <li>Access is limited by role, and every action is recorded in the activity log.</li>
        <li>Uploaded files are private and open only to signed-in users.</li>
        <li>The connection is encrypted (HTTPS) when the system is used online.</li>
    </ul>

    <h2>How long it is kept</h2>
    <p>
        Records are kept for as long as they are needed for supply and procurement records and audit, following
        the University's records retention rules. Accounts that are no longer used are deactivated by the
        Supply Office.
    </p>

    <h2>Your rights</h2>
    <p>
        Under RA 10173 you have the right to be informed, to access your personal data, to have errors corrected,
        to object to processing, to have data blocked or erased where allowed, to data portability, and to file a
        complaint with the National Privacy Commission.
    </p>

    <h2>Contact</h2>
    <p>
        For questions or requests about your personal data, contact the Supply Office or the University's
        Data Protection Officer.
    </p>

    <p class="privacy-back"><a href="{{ route('login') }}">Back to sign in</a></p>
</main>
</body>
</html>
