<?php
// --- B2B LEAD GENERATION & DATABASE LOGIC ---
$status_msg = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $agency_name = htmlspecialchars($_POST['agency_name'] ?? '');
    $contact_person = htmlspecialchars($_POST['contact_person'] ?? '');
    $email = htmlspecialchars($_POST['email'] ?? '');
    $fleet_size = htmlspecialchars($_POST['fleet_size'] ?? '');

    if(!empty($agency_name) && !empty($email) && !empty($contact_person)) {
        $mysqli = new mysqli("localhost", "root", "", "aenamts");
        if (!$mysqli->connect_error) {
            $stmt = $mysqli->prepare("INSERT INTO PartnerInquiries (agency_name, contact_person, email, fleet_size) VALUES (?, ?, ?, ?)");
            if ($stmt) {
                $stmt->bind_param("ssss", $agency_name, $contact_person, $email, $fleet_size);
                if ($stmt->execute()) {
                    $status_msg = "<div style='background: rgba(16, 185, 129, 0.1); border: 1px solid #10b981; color: #10b981; padding: 16px; border-radius: 8px; margin-bottom: 25px;'><i class='fas fa-check-circle'></i> <strong>Inquiry Received.</strong> An AETMS integration specialist will contact $contact_person shortly to discuss onboarding your fleet.</div>";
                }
                $stmt->close();
            }
            $mysqli->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Advance Emergency Traffic Management System | AETMS</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <nav class="navbar">
        <div class="logo">
            <i class="fas fa-truck-medical logo-icon"></i> AETMS
        </div>
        <ul class="nav-links">
            <li><a href="#problem">The Reality</a></li>
            <li><a href="#scenarios">Situational Impact</a></li>
            <li><a href="#technology">Architecture</a></li>
            <li><a href="#team">Architects</a></li>
        </ul>
        <a href="#get-started" class="btn btn-danger">Get Started</a>
    </nav>

    <section class="hero bg-dark-1">
        <div class="container-inner reveal">
            <h1 style="color: var(--neon-red); font-size: 18px; letter-spacing: 3px; text-transform: uppercase; margin-bottom: 20px;">
                Advance Emergency Traffic Management System
            </h1>
            <h1>Securing the Right of Way.<br>Saving Critical Seconds.</h1>
            <p style="color: #cbd5e1;">AETMS dynamically overrides urban traffic signals, ensuring emergency vehicles never encounter a red light during a life-saving response.</p>
            <div style="display: flex; gap: 20px; justify-content: center; margin-top: 40px;">
                <a href="#get-started" class="btn btn-danger">Get Started <i class="fas fa-arrow-right"></i></a>
                <a href="#scenarios" class="btn btn-outline">View Scenarios</a>
            </div>
        </div>
    </section>

    <section id="problem" class="bg-dark-2">
        <div class="container-inner">
            <div class="split-layout reveal">
                <div>
                    <h2 style="font-size: 42px; margin-bottom: 20px; font-weight: 700; line-height: 1.2;">The Fatal Cost of <span class="text-red">Congestion</span></h2>
                    <p style="color: var(--text-muted); margin-bottom: 30px; font-size: 18px;">
                        In densely populated urban environments, sirens and flashing lights are no longer enough. Ambulances and fire engines routinely become trapped in gridlock, leading to delayed medical interventions and catastrophic intersection collisions. 
                    </p>
                    <p style="color: var(--text-muted); font-size: 18px;">
                        <strong>AETMS solves this.</strong> By utilizing long-range LoRa networks, our onboard modules communicate with traffic lights miles ahead, safely flushing cross-traffic and locking a green corridor *before* the emergency vehicle arrives.
                    </p>
                </div>
                <div class="image-wrapper" style="height: 450px;">
                    <img src="https://images.indianexpress.com/2024/01/unnamed-file.png" alt="Ambulance stuck in heavy city traffic">
                    <div class="img-overlay">
                        <h3 style="font-size: 24px;">Current Reality</h3>
                        <p style="color: #cbd5e1;">Sirens rely on driver compliance in gridlocked intersections.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section id="scenarios" class="bg-dark-1">
        <div class="container-inner">
            <div class="reveal">
                <h2 class="section-title">Emergency <span class="text-red">Scenarios</span></h2>
                <p class="section-subtitle">How AETMS adapts to the unique operational requirements of different first responder divisions.</p>
            </div>

            <div class="slider-container reveal reveal-delay-1">
                <div class="slider-track" id="sliderTrack">
                    
                    <div class="slide">
                        <div class="slide-content">
                            <i class="fas fa-heartbeat" style="font-size: 40px; color: var(--neon-red); margin-bottom: 20px;"></i>
                            <h3 style="font-size: 32px; margin-bottom: 15px;">Critical Medical Transport</h3>
                            <p style="color: var(--text-muted); font-size: 18px; margin-bottom: 20px;">For patients requiring immediate surgical intervention, sudden stops and sharp turns at red lights can be fatal. AETMS secures a perfectly smooth, uninterrupted green corridor, allowing paramedics to perform CPR and delicate procedures in transit safely.</p>
                            <ul class="feature-list">
                                <li><i class="fas fa-check text-red"></i> Zero red-light braking forces.</li>
                                <li><i class="fas fa-check text-red"></i> Fastest route to Level 1 Trauma Centers.</li>
                            </ul>
                        </div>
                        <img src="https://images.unsplash.com/photo-1516841273335-e39b37888115?auto=format&fit=crop&w=1000&q=80" class="slide-image" alt="Paramedics pushing stretcher">
                    </div>

                    <div class="slide">
                        <div class="slide-content">
                            <i class="fas fa-fire-extinguisher" style="font-size: 40px; color: #f59e0b; margin-bottom: 20px;"></i>
                            <h3 style="font-size: 32px; margin-bottom: 15px;">Heavy Fire Apparatus</h3>
                            <p style="color: var(--text-muted); font-size: 18px; margin-bottom: 20px;">Fire engines are massive vehicles that require significantly longer stopping distances. AETMS prevents multi-vehicle intersection pile-ups by preemptively forcing cross-traffic to a halt long before the apparatus enters the intersection.</p>
                            <ul class="feature-list">
                                <li><i class="fas fa-check text-red"></i> Multi-lane traffic clearing.</li>
                                <li><i class="fas fa-check text-red"></i> Prevents catastrophic T-bone collisions.</li>
                            </ul>
                        </div>
                        <img src="https://www.london-fire.gov.uk/media/3394/equipment-carry-600.jpg" class="slide-image" alt="Firefighters responding">
                    </div>

                    <div class="slide">
                        <div class="slide-content">
                            <i class="fas fa-shield-alt" style="font-size: 40px; color: var(--neon-blue); margin-bottom: 20px;"></i>
                            <h3 style="font-size: 32px; margin-bottom: 15px;">Law Enforcement Response</h3>
                            <p style="color: var(--text-muted); font-size: 18px; margin-bottom: 20px;">During high-speed responses or pursuits, managing civilian traffic is critical. AETMS allows patrol vehicles to slice through congested city blocks rapidly while isolating active pursuit zones from civilian cross-traffic.</p>
                            <ul class="feature-list">
                                <li><i class="fas fa-check text-red"></i> Rapid urban sector containment.</li>
                                <li><i class="fas fa-check text-red"></i> Civilian collision mitigation.</li>
                            </ul>
                        </div>
                        <img src="https://media.istockphoto.com/id/1428172137/photo/handcuffed-suspect-being-arrested-by-police-at-night.jpg?s=612x612&w=0&k=20&c=EtUqmSbMI93fixov_MjYc-3opRNxQSZIo1AYlxlaJTA=" class="slide-image" alt="Police car with lights on">
                    </div>

                </div>

                <div class="slider-controls">
                    <button class="slider-btn" id="prevBtn"><i class="fas fa-chevron-left"></i></button>
                    <button class="slider-btn" id="nextBtn"><i class="fas fa-chevron-right"></i></button>
                </div>
            </div>
        </div>
    </section>

    <section id="impact" class="bg-dark-2">
        <div class="container-inner">
            <div class="split-layout reveal">
                <div class="image-wrapper" style="background: white; padding: 20px; display: flex; align-items: center; justify-content: center;">
                    <img src="https://images.unsplash.com/photo-1551288049-bebda4e38f71?auto=format&fit=crop&w=1000&q=80" alt="Data Analytics Graph showing reduced response times">
                </div>
                <div>
                    <h2 style="font-size: 42px; margin-bottom: 20px; font-weight: 700; line-height: 1.2;">Data-Driven <span class="text-red">Efficiency</span></h2>
                    <p style="color: var(--text-muted); font-size: 18px;">
                        Implementation of AETMS yields measurable, life-saving metrics across all emergency response branches.
                    </p>
                    <ul class="feature-list" style="margin-top: 20px;">
                        <li><i class="fas fa-chart-line text-red"></i> <strong>Up to 40% reduction</strong> in response times.</li>
                        <li><i class="fas fa-shield-alt text-red"></i> <strong>Near-zero</strong> intersection collisions.</li>
                        <li><i class="fas fa-leaf text-red"></i> <strong>Significant reduction</strong> in fleet fuel consumption.</li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    <section id="technology" class="bg-dark-1">
        <div class="container-inner">
            <div class="reveal">
                <h2 class="section-title">System <span class="text-red">Architecture</span></h2>
                <p class="section-subtitle">A decentralized, highly-resilient network utilizing low-latency V2I (Vehicle-to-Infrastructure) hardware.</p>
            </div>
            
            <div class="arch-grid">
                <div class="glass-card reveal reveal-delay-1">
                    <div class="arch-icon"><i class="fas fa-microchip"></i></div>
                    <h3 style="font-size: 24px; margin-bottom: 15px;">1. Onboard Modules</h3>
                    <p style="color: var(--text-muted);">Installed directly into the fleet. Features Neo78N GPS tracking, RFID driver authentication, and an HC12 LoRa Transceiver to securely broadcast priority status.</p>
                </div>
                <div class="glass-card reveal reveal-delay-2">
                    <div class="arch-icon"><i class="fas fa-traffic-light"></i></div>
                    <h3 style="font-size: 24px; margin-bottom: 15px;">2. Intersection Nodes</h3>
                    <p style="color: var(--text-muted);">Roadside infrastructure powered by Raspberry Pi and Arduino. Detects approaching modules, triggers Blue LED alerts, and overrides local traffic lights.</p>
                </div>
                <div class="glass-card reveal reveal-delay-3">
                    <div class="arch-icon"><i class="fas fa-server"></i></div>
                    <h3 style="font-size: 24px; margin-bottom: 15px;">3. Central Command</h3>
                    <p style="color: var(--text-muted);">The nerve center. Our backend processes real-time telemetry, dynamically optimizes the fastest route, and logs incident data via MongoDB and PHP architecture.</p>
                </div>
            </div>
            
            <div class="image-wrapper reveal" style="margin-top: 60px; background: white; padding: 20px; aspect-ratio: 21 / 9; display: flex; align-items: center; justify-content: center;">
                <img src="images/flc.png" alt="AETMS Operational Flowchart" style="width: 100%; height: 100%; object-fit: contain; object-position: center;">
            </div>

        </div>
    </section>

    <section id="team" class="bg-dark-2">
        <div class="container-inner">
            <div class="reveal">
                <h2 class="section-title">The <span class="text-red">Architects</span></h2>
                <p class="section-subtitle">Developed by The Risers Community at JIS College of Engineering.</p>
            </div>
            
            <div class="team-grid">
                <div class="glass-card team-card reveal"><div class="team-img-wrapper"><img src="images/team2.jpg" alt="Rajat Mitra"></div><h3>Rajat Mitra</h3><p class="text-red">System Architect</p></div>
                <div class="glass-card team-card reveal reveal-delay-1"><div class="team-img-wrapper"><img src="images/team1.png" alt="Roshan Kumar"></div><h3>Roshan Kumar</h3><p class="text-red">Hardware Lead</p></div>
                <div class="glass-card team-card reveal reveal-delay-2"><div class="team-img-wrapper"><img src="images/team3.jpg" alt="Sahin Molla"></div><h3>Sahin Molla</h3><p class="text-red">Routing Algorithms</p></div>
                <div class="glass-card team-card reveal"><div class="team-img-wrapper"><img src="images/team4.jpg" alt="Sahitya Raj"></div><h3>Sahitya Raj</h3><p class="text-red">Backend Dev</p></div>
                <div class="glass-card team-card reveal reveal-delay-1"><div class="team-img-wrapper"><img src="images/team5.jpg" alt="Surojit Pal"></div><h3>Surojit Pal</h3><p class="text-red">Infrastructure</p></div>
        </div>
    </section>

    <section id="get-started" class="bg-dark-1">
        <div class="container-inner">
            <div class="cta-box reveal">
                <h2 style="font-size: 42px; margin-bottom: 20px; font-weight: 700;">Ready to Integrate Your Fleet?</h2>
                <p style="color: var(--text-muted); font-size: 20px; margin-bottom: 40px; max-width: 600px; margin-inline: auto;">
                    Access the Advance Emergency Traffic Management System command portal to register new onboard modules or monitor active fleet deployments.
                </p>
                <div style="display: flex; gap: 20px; justify-content: center; flex-wrap: wrap;">
                    <a href="signup.php" class="btn btn-danger" style="font-size: 18px; padding: 18px 40px;">
                        <i class="fas fa-user-plus"></i> Register New Node
                    </a>
                    <a href="signin.php" class="btn btn-outline" style="font-size: 18px; padding: 18px 40px; background: var(--bg-shade-1);">
                        <i class="fas fa-sign-in-alt"></i> System Login
                    </a>
                </div>
            </div>
        </div>
    </section>

    <footer class="bg-dark-1" style="text-align: center; padding: 40px 20px; border-top: 1px solid var(--glass-border);">
        <div class="logo" style="justify-content: center; margin-bottom: 15px; font-size: 24px;">
            <i class="fas fa-truck-medical text-red"></i> AETMS
        </div>
        <p style="color: var(--text-muted); font-size: 15px;">Advance Emergency Traffic Management System.</p>
        <p style="color: var(--text-muted); font-size: 14px; margin-top: 10px;">&copy; <?php echo date("Y"); ?> All Rights Reserved.</p>
    </footer>

    <script>
        // 1. Scroll Reveal Animation
        document.addEventListener("DOMContentLoaded", function() {
            const reveals = document.querySelectorAll(".reveal");
            const revealOnScroll = new IntersectionObserver(function(entries, observer) {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add("active");
                    }
                });
            }, { threshold: 0.15, rootMargin: "0px 0px -50px 0px" });

            reveals.forEach(reveal => revealOnScroll.observe(reveal));
        });

        // 2. Custom Sliding Panel Logic with Auto-Slide
        const track = document.getElementById('sliderTrack');
        const prevBtn = document.getElementById('prevBtn');
        const nextBtn = document.getElementById('nextBtn');
        
        let currentIndex = 0;
        const totalSlides = 3;
        let slideInterval; // Variable to store our timer

        function updateSliderPosition() {
            // Moves the track left by increments of 33.333% (since track is 300% wide)
            track.style.transform = `translateX(-${currentIndex * 33.333}%)`;
        }

        function goToNextSlide() {
            currentIndex = (currentIndex === totalSlides - 1) ? 0 : currentIndex + 1;
            updateSliderPosition();
        }

        function goToPrevSlide() {
            currentIndex = (currentIndex === 0) ? totalSlides - 1 : currentIndex - 1;
            updateSliderPosition();
        }

        // --- Manual Controls ---
        nextBtn.addEventListener('click', () => {
            goToNextSlide();
            resetAutoSlide(); // Restart timer if user clicks
        });

        prevBtn.addEventListener('click', () => {
            goToPrevSlide();
            resetAutoSlide(); // Restart timer if user clicks
        });

        // --- Automatic Sliding Controls ---
        function startAutoSlide() {
            // Change slide every 5000 milliseconds (5 seconds)
            slideInterval = setInterval(goToNextSlide, 5000); 
        }

        function resetAutoSlide() {
            // Clears the current timer and starts a fresh one
            clearInterval(slideInterval);
            startAutoSlide();
        }

        // Start the automatic sliding when the page loads
        startAutoSlide();
    </script>
</body>
</html>