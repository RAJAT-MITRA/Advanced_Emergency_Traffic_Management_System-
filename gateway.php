<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AETMS | Authentication Gateway</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <style>
        /* Specific layout adjustments for the gateway page */
        .gateway-wrapper {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 5%;
        }
        .gateway-container {
            max-width: 1000px;
            width: 100%;
        }
        .gateway-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 40px;
            margin-top: 40px;
        }
        .gateway-card {
            text-align: center;
            padding: 60px 40px;
        }
        .gateway-icon {
            font-size: 60px;
            color: var(--neon-blue);
            margin-bottom: 20px;
            text-shadow: 0 0 20px var(--blue-glow);
        }
        .gateway-card.register-card .gateway-icon {
            color: var(--neon-red);
            text-shadow: 0 0 20px var(--red-glow);
        }
        @media (max-width: 768px) {
            .gateway-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

    <div class="ambient-bg">
        <div class="orb orb-1"></div>
        <div class="orb orb-2"></div>
        <div class="orb orb-3"></div>
    </div>

    <nav class="navbar" style="position: absolute; width: 100%; background: transparent; border: none; box-shadow: none; backdrop-filter: none;">
        <div class="logo">
            <img src="images/Aetms.png" alt="AETMS Logo" style="height: 45px; width: auto; object-fit: contain;"> 
            AETMS
        </div>
        <a href="index.php" class="btn btn-outline"><i class="fas fa-arrow-left"></i> Back to Main Site</a>
    </nav>

    <div class="gateway-wrapper">
        <div class="gateway-container reveal active">
            
            <div style="text-align: center; margin-bottom: 20px;">
                <h1 style="font-size: 42px; font-weight: 700; margin-bottom: 10px;">Command <span class="text-red">Portal</span></h1>
                <p style="color: var(--text-muted); font-size: 18px;">Select your authorization level to proceed into the system.</p>
            </div>

            <div class="gateway-grid">
                <div class="glass-card gateway-card reveal reveal-delay-1 active">
                    <i class="fas fa-fingerprint gateway-icon" style="color: var(--neon-blue);"></i>
                    <h2 style="font-size: 28px; margin-bottom: 15px;">System Login</h2>
                    <p style="color: var(--text-muted); margin-bottom: 30px; font-size: 16px;">
                        Access the Central Command dashboard to monitor your active fleet and view telemetry data.
                    </p>
                    <a href="signin.php" class="btn btn-outline" style="width: 100%; justify-content: center; border-color: var(--neon-blue); color: var(--neon-blue);">
                        Authenticate <i class="fas fa-sign-in-alt" style="margin-left: 8px;"></i>
                    </a>
                </div>

                <div class="glass-card gateway-card register-card reveal reveal-delay-2 active">
                    <i class="fas fa-network-wired gateway-icon"></i>
                    <h2 style="font-size: 28px; margin-bottom: 15px;">Register Node</h2>
                    <p style="color: var(--text-muted); margin-bottom: 30px; font-size: 16px;">
                        Integrate a new emergency vehicle or intersection node into the AETMS grid infrastructure.
                    </p>
                    <a href="signup.php" class="btn btn-danger" style="width: 100%; justify-content: center;">
                        Initialize Setup <i class="fas fa-user-plus" style="margin-left: 8px;"></i>
                    </a>
                </div>
            </div>

        </div>
    </div>

</body>
</html>