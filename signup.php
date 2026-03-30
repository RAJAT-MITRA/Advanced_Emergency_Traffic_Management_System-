<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link rel="stylesheet" href="signup.css">
    <title>AENATMS | Sign Up</title>
    <style>
        /* Hide the Register button by default */
        .submit {
            display: none;
        }
        /* Style for the visible Register button */
        .submit.visible {
            display: block;
        }
       
        .register-container {
            max-width: 600px;
            width: 100%;
        }
        .slide {
            display: none;
        }
        .slide.active {
            display: block;
        }
        .input-box {
            margin-bottom: 20px;
            position: relative;
        }
        .input-box label {
            text-align: center;
            font-size: 15px;
            color: #fff;
            display: block;
            margin-top: 5px;
            position: absolute;
            left: 0;
            right: 0;
            bottom: -45px; /* Adjust this value to place the label below the input field */
            text-align: center;
            padding-bottom: 10px;
        }
        .input-box input[type="file"] {
            width: 100%;
        }
        .two-columns {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
        }
        .two-columns .input-box {
            flex: 1;
            min-width: calc(50% - 20px);
        }
        .form-navigation {
            display: flex;
            justify-content: space-between;
            margin-top: 20px;
        }
        .nav-button-container {
            display: flex;
            align-items: center;
        }
        .nav-button-container i {
            margin: 0 10px;
            cursor: pointer;
        }
    </style>
</head>
<body>
    <div class="wrapper">
        <nav class="nav">
            <div class="nav-logo">
                <p>AENATMS</p>
            </div>
            <div class="nav-menu">
                <ul>
                    <li><a href="index.php" class="link">Home</a></li>
                    <li><a href="#" class="link">Blog</a></li>
                    <li><a href="#" class="link">Services</a></li>
                    <li><a href="#" class="link">About</a></li>
                </ul>
            </div>
            <div class="nav-button">
                <a href="signin.php"><button class="btn white-btn">Sign In</button></a>
                <a href="signup.php"><button class="btn">Sign Up</button></a>
            </div>
        </nav>
       
        <div class="form-box">
            <div class="register-container">
                <div class="top">
                    <span>Have an account? <a href="signin.php">Login</a></span>
                    <!-- Removed Sign Up header -->
                </div>

                <form id="signupForm" method="POST" action="signup_db.php" enctype="multipart/form-data">

                    <!-- Slide 1: Admin Details -->
                    <div class="slide active">
                        <div class="two-columns">
                            <div class="input-box">
                                <input type="text" name="adminName" class="input-field" placeholder="Admin Name" pattern="[A-Za-z\s]+" title="Only letters and spaces are allowed" required>
                                <i class="bx bx-user"></i>
                            </div>
                            <div class="input-box dropdown">
                                <button type="button" name="serviceRequired" class="dropdown-button">Service Required</button>
                                <div class="dropdown-content">
                                    <a href="#" data-value="Ambulance">Ambulance</a>
                                    <a href="#" data-value="Fire Brigade">Fire Brigade</a>
                                    <a href="#" data-value="Police Cars">Police Cars</a>
                                    <a href="#" data-value="Others">Others</a>
                                </div>
                            </div>
                            <div class="input-box">
                                <input type="text" name="position" class="input-field" placeholder="Position" pattern="[A-Za-z\s]+" title="Only letters and spaces are allowed" required>
                                <i class="bx bx-user"></i>
                            </div>
                            <div class="input-box">
                                <input type="text" name="aadhaarNumber" id="aadhaarNumber" class="input-field" placeholder="Aadhaar Number" pattern="\d{12}" maxlength="12" required>
                                <i class="bx bx-id-card"></i>
                            </div>
                            <div class="input-box">
                                <input type="text" name="officeName" class="input-field" placeholder="Office/Company/NGO Name" required>
                                <i class="bx bx-building"></i>
                            </div>
                            <div class="input-box">
                                <input type="text" name="address" class="input-field" placeholder="Address" required>
                                <i class="bx bx-map"></i>
                            </div>
                            <div class="input-box">
                                <input type="text" name="officeNumber" id="officeNumber" class="input-field" placeholder="Office Number" pattern="\d{1,10}" maxlength="14" title="Only numbers are allowed and up to 14 digits" required>
                                <i class="bx bx-phone"></i>
                            </div>
                            <div class="input-box">
                                <input type="email" name="officeEmail" id="officeEmail" class="input-field" placeholder="Office Email" pattern="[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}" title="Enter a valid email address" required>
                                <i class="bx bx-envelope"></i>
                            </div>
                        </div>
                    </div>

                    <!-- Slide 2: Driver Details -->
                    <div class="slide">
                        <header>Driver Details</header>
                        <div class="two-columns">
                            <div class="input-box">
                                <input type="text" name="driverName" class="input-field" placeholder="Driver Name" pattern="[A-Za-z\s]+" title="Only letters and spaces are allowed" required>
                                <i class="bx bx-user"></i>
                            </div>
                            <div class="input-box">
                                <input type="text" name="driverAadhaarNumber" id="driverAadhaarNumber" class="input-field" placeholder="Driver Aadhaar Number" pattern="\d{12}" maxlength="12" required>
                                <i class="bx bx-id-card"></i>
                            </div>
                            <div class="input-box">
                                <input type="text" name="driverAddress" class="input-field" placeholder="Address" required>
                                <i class="bx bx-map"></i>
                            </div>
                            <div class="input-box dropdown">
                                <button type="button" name="addressProof" class="dropdown-button" id="addressProofDropdown">Address Proof</button>
                                <div class="dropdown-content">
                                    <a href="#" data-value="PAN ID">PAN ID</a>
                                    <a href="#" data-value="Aadhaar ID">Aadhaar ID</a>
                                    <a href="#" data-value="Voter ID">Voter ID</a>
                                </div>
                            </div>
                            <div class="input-box">
                                <input type="text" name="addressProofNumber" id="addressProofInput" class="input-field" placeholder="Enter ID Number" maxlength="10" required>
                                <i class="bx bx-id-card"></i>
                            </div>
                            <div class="input-box">
                                <input type="text" name="drivingLicenseNumber" id="drivingLicenseNumber" class="input-field" placeholder="Driving License Number" pattern="[A-Za-z0-9]{1,16}" maxlength="16" title="Only 16 alphanumeric characters are allowed" required>
                                <i class="bx bx-id-card"></i>
                            </div>
                        </div>
                    </div>

                    <!-- Slide 3: Vehicle Details -->
                    <div class="slide">
                        <header>Vehicle Details</header>
                        <div class="two-columns">
                            <div class="input-box">
                                <input type="text" name="brandName" class="input-field" placeholder="Brand Name" required>
                                <i class="bx bx-car"></i>
                            </div>
                            <div class="input-box">
                                <input type="text" name="modelNameNumber" class="input-field" placeholder="Model Name/Number" required>
                                <i class="bx bx-car"></i>
                            </div>
                            <div class="input-box">
                                <input type="text" name="vehicleRegisteredNo" id="vehicleRegisteredNo" class="input-field" placeholder="Vehicle Registered No." maxlength="17" required>
                                <i class="bx bx-car"></i>
                            </div>
                            <div class="input-box">
                                <input type="file" name="vehiclePicture" id="vehicleImage" class="input-field" accept="image/*" required>
                                <i class="bx bx-image"></i>
                            </div>
                        </div>
                    </div>

                    <!-- Slide 4: Image Uploads -->
                    <div class="slide">
                        <div class="two-columns">
                            <div class="input-box">
                                <input type="file" name="adminImage" id="adminImage" class="input-field" accept="image/*" required>
                                <label for="adminImage">Admin Image</label>
                            </div>
                            <div class="input-box">
                                <input type="file" name="aadhaarImage" id="adminAadhaarImage" class="input-field" accept="image/*" required>
                                <label for="adminAadhaarImage">Aadhaar ID of Admin</label>
                            </div>
                            <div class="input-box">
                                <input type="file" name="officeBillImage" id="officeBillImage" class="input-field" accept="image/*" required>
                                <label for="officeBillImage">Electricity Bill of Office</label>
                            </div>
                            <div class="input-box">
                                <input type="file" name="driverImage" id="driverImage" class="input-field" accept="image/*" required>
                                <label for="driverImage">Driver Image</label>
                            </div>
                            <div class="input-box">
                                <input type="file" name="addressProofImage" id="addressProofImage" class="input-field" accept="image/*" required>
                                <label for="addressProofImage">Address Proof of Driver</label>
                            </div>
                        </div>
                    </div>

                    <!-- Navigation Buttons -->
                    <div class="form-navigation">
            <div class="nav-button-container">
                <i class='bx bx-chevron-left' id="prevArrow"></i>
                <button type="button" id="prevButton" class="nav-button">Previous</button>
            </div>
            <div class="nav-button-container">
                <button type="button" id="nextButton" class="nav-button">Next</button>
                <i class='bx bx-chevron-right' id="nextArrow"></i>
            </div>
        </div>
                    <!-- Register Button -->
                    <button type="submit" class="submit" id="registerBtn">Register</button>
                </form>
            </div>
        </div>
    </div>

    <script>
let currentSlide = 0;
    const slides = document.querySelectorAll('.slide');
    const totalSlides = slides.length;
    const nextButton = document.getElementById('nextButton');
    const prevButton = document.getElementById('prevButton');
    const nextArrow = document.getElementById('nextArrow');
    const prevArrow = document.getElementById('prevArrow');
    const registerBtn = document.getElementById('registerBtn');

    function showSlide(index) {
        slides.forEach((slide, i) => {
            slide.classList.toggle('active', i === index);
        });
        if (index === totalSlides - 1) {
            registerBtn.classList.add('visible');
            nextButton.style.display = 'none';
            nextArrow.style.display = 'none';
        } else {
            registerBtn.classList.remove('visible');
            nextButton.style.display = 'inline-block';
            nextArrow.style.display = 'inline-block';
        }
        prevButton.style.display = index === 0 ? 'none' : 'inline-block';
        prevArrow.style.display = index === 0 ? 'none' : 'inline-block';
    }

    showSlide(currentSlide);

    nextButton.addEventListener('click', () => {
        if (currentSlide < totalSlides - 1) {
            currentSlide++;
            showSlide(currentSlide);
        }
    });

    prevButton.addEventListener('click', () => {
        if (currentSlide > 0) {
            currentSlide--;
            showSlide(currentSlide);
        }
    });

    nextArrow.addEventListener('click', () => {
        if (currentSlide < totalSlides - 1) {
            currentSlide++;
            showSlide(currentSlide);
        }
    });

    prevArrow.addEventListener('click', () => {
        if (currentSlide > 0) {
            currentSlide--;
            showSlide(currentSlide);
        }
    });

       

        // Handle dropdown for service selection
        document.querySelectorAll('.dropdown-content a').forEach(item => {
            item.addEventListener('click', function() {
                this.closest('.dropdown').querySelector('.dropdown-button').textContent = this.textContent;
                this.closest('.dropdown').querySelector('.dropdown-content').style.display = 'none';
                // Store selected value in hidden input or use it as needed
                document.querySelector('input[name="serviceRequired"]').value = this.dataset.value;
            });
        });

        // Handle address proof dropdown
        document.getElementById('addressProofDropdown').addEventListener('click', function() {
            this.nextElementSibling.style.display = 'block';
        });

        document.querySelectorAll('#addressProofDropdown + .dropdown-content a').forEach(item => {
            item.addEventListener('click', function() {
                const value = this.dataset.value;
                document.getElementById('addressProofInput').placeholder = `Enter ${value} Number`;
                document.getElementById('addressProofInput').value = '';
                this.parentElement.style.display = 'none';
            });
        });

        // Optional: Form validation and input sanitization
    </script>
</body>
</html>
