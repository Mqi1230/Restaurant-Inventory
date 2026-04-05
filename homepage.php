<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8"/>
  <meta content="width=device-width, initial-scale=1" name="viewport"/>
  <title>Halfday x Hëyëë</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css" rel="stylesheet"/>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display&amp;family=Open+Sans&amp;display=swap" rel="stylesheet"/>
  <style>
    body {
      font-family: 'Open Sans', sans-serif;
      background-color: #fafafa;
    }
    h1, h2, h3, h4, h5, h6 {
      font-family: 'Playfair Display', serif;
    }
    /* Custom shapes for images */
    .clip-top-left {
      clip-path: polygon(0 0, 100% 0, 100% 100%, 0 85%);
    }
    .clip-bottom-right {
      clip-path: polygon(15% 0, 100% 0, 100% 100%, 0 100%);
    }
    .clip-rounded-top-left {
      border-top-left-radius: 3rem;
    }
    .clip-rounded-bottom-right {
      border-bottom-right-radius: 3rem;
    }
  </style>
</head>
<body class="relative overflow-x-hidden text-gray-900 bg-white">
  <header class="flex justify-between items-center px-6 md:px-20 py-6 max-w-[1280px] mx-auto">
    <div class="flex items-center space-x-2">
      <img alt="logo" class="w-8 h-8" height="32" src="images/logo.jpg" width="32"/>
      <span class="font-serif text-lg font-semibold select-none">Halfday x Hëyëë</span>
    </div>
    

    <a href="customer_booking.php">
      <button class="hidden md:block bg-[#9B6B56] text-white text-sm font-semibold px-5 py-2 rounded-md hover:bg-[#7f5545] transition" type="button">
        Book a Table
      </button>
    </a>
  </header>
  <main class="max-w-[1280px] mx-auto px-6 md:px-20">
    <!-- Section 1 -->
    <section class="relative flex flex-col md:flex-row items-center md:items-start gap-10 md:gap-20 mt-10 md:mt-20">
      <div class="md:w-1/2 max-w-md">
        <h1 class="text-[#9B6B56] font-serif text-3xl md:text-4xl font-semibold leading-snug mb-4">
          An Ambient
          <br/>
          Dining Experience
        </h1>
        <p class="text-gray-600 text-sm md:text-base mb-6 leading-relaxed">
          Join us at the table as you dine for the perfect meal. We treat all of our customers with utmost care and service.
          <br/>
          Have a taste and enjoy our fine dishes all day you're at it.
        </p>
        <div class="flex space-x-4">
          <a href="customer_booking.php">
            <button class="bg-[#9b6b56] text-white text-xs md:text-sm font-semibold px-6 py-2 rounded-md hover:bg-[#15203a] transition" type="button">
              Book a Table
            </button>
          </a>
        </div>
      </div>
      <div class="relative md:w-1/2 flex justify-center md:justify-end items-center gap-1 md:gap-10">
        <img alt="cafe" class="rounded-[3rem] w-96 h-96 object-cover" height="384" src="images/picture.jpg" width="384"/>
        <div class="absolute bottom-0 left-0 w-44 h-44 rounded-full border-4 border-white shadow-lg overflow-hidden" style="box-shadow: 0 0 15px rgba(0,0,0,0.15);">
          <img alt="food" class="w-full h-full object-cover rounded-full" height="176" src="images/food1.jpg" width="176"/>
        </div>
        <div class="absolute bottom-20 left-44 w-36 h-36 rounded-full border-4 border-white shadow-lg overflow-hidden" style="box-shadow: 0 0 15px rgba(0,0,0,0.15);">
          <img alt="food" class="w-full h-full object-cover rounded-full" height="144" src="images/food2.jpg" width="144"/>
        </div>
        <div class="absolute bottom-10 left-80 w-28 h-28 rounded-full border-4 border-white shadow-lg overflow-hidden" style="box-shadow: 0 0 15px rgba(0,0,0,0.15);">
          <img alt="food" class="w-full h-full object-cover rounded-full" height="112" src="images/food3.jpg" width="112"/>
        </div>
        <button aria-label="Our Gallery" class="absolute bottom-10 right-0 bg-[#1B2A4E] text-white text-xs font-semibold px-5 py-2 rounded-md hover:bg-[#15203a] transition flex items-center space-x-1" type="button">
          <i class="fas fa-chevron-right text-[10px]"></i>
        </button>
      </div>
    </section>
    
    <!-- Section 2 -->
    <section class="relative flex flex-col md:flex-row items-center md:items-start gap-10 md:gap-20 mt-20 mb-20">
      <div class="md:w-1/2 max-w-md order-2 md:order-1">
        <h2 class="text-[#9B6B56] font-serif text-3xl md:text-4xl font-semibold leading-snug mb-4">
          Tradition
          <br/>
          & Family Recipes
        </h2>
        <p class="text-gray-600 text-sm md:text-base mb-6 leading-relaxed">
          Passed down through generations, our recipes are crafted with love and care. Experience the authentic taste of our family traditions.
        </p>
        <div class="flex space-x-4">
          <button class="bg-[#9b6b56] text-white text-xs md:text-sm font-semibold px-6 py-2 rounded-md hover:bg-[#15203a] transition" type="button">
            About Us
          </button>
        </div>
      </div>
      <div class="relative md:w-1/2 flex justify-center md:justify-start items-center gap-6 md:gap-10 order-1 md:order-2">
        <img alt="cafe" class="rounded-[3rem] w-72 h-72 object-cover" height="320" src="images/homepage.jpg" width="320"/>
      </div>
    </section>
    
    <!-- Testimonial -->
    <section class="max-w-xl mx-auto text-center mb-20 px-4">
      <div class="flex justify-center mb-4 space-x-1 text-[#9B6B56]">
        <i class="fas fa-star text-sm"></i>
        <i class="fas fa-star text-sm"></i>
        <i class="fas fa-star text-sm"></i>
        <i class="fas fa-star text-sm"></i>
        <i class="fas fa-star text-sm"></i>
      </div>
      <p class="text-xs md:text-sm text-gray-600 italic mb-4 leading-relaxed">
        My favorite place! The ambiance is perfect, and the food is always delicious. Highly recommend!
      </p>
      <button aria-label="Read more testimonials" class="text-xs text-[#9B6B56] underline hover:text-[#7f5545] transition" type="button">
        Read more
      </button>
    </section>
  </main>
  
  <footer class="max-w-[1280px] mx-auto px-6 md:px-20 py-10 flex flex-col md:flex-row justify-between items-center text-xs text-gray-600 select-none">
    <div class="mb-6 md:mb-0">
      <p>+60 7-454 2108</p>
      <p>2, Jalan Betik, Taman Maju, 86400 Parit Raja, Johor Darul Ta'zim</p>
    </div>

    <div class="flex items-center space-x-4 text-[#9B6B56]">
      <a aria-label="Login" class="hover:text-[#7f5545] transition" href="login.php">
        <i class="fas fa-sign-in-alt"></i>
      </a>
    </div>
  </footer>
  
  <div class="max-w-[1280px] mx-auto px-6 md:px-20 pb-6 text-center text-xs text-gray-400 select-none">
    <p>Halfday x Hëyëë</p>
  </div>
</body>
</html>
