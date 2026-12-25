<?php
// session_start(); // يتم تشغيلها من router
// db config included in router

// يتم تجهيز المتغيرات $booking_type, $selected_item, $items_list, $max_guests 
// من خلال الـ BookingController
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?php echo ($booking_type == 'offer') ? 'حجز عرض' : 'حجز غرفة'; ?> | Five-Stars Hotel</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="/Hotel_/public/css/Booking.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="/Hotel_/public/css/layout.css?v=<?php echo time(); ?>">
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@300;400;500;700&display=swap" rel="stylesheet">
    <!-- <style>
        /* ستايل إضافي للـ Modal */
        .custom-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            justify-content: center;
            align-items: center;
            z-index: 9999;
        }
        .custom-modal.show {
            display: flex;
        }
        .modal-content {
            background: white;
            border-radius: 20px;
            padding: 30px;
            text-align: center;
            max-width: 400px;
            width: 90%;
            animation: fadeIn 0.3s ease;
        }
        .modal-content i {
            font-size: 60px;
            color: #e74c3c;
            margin-bottom: 15px;
        }
        .modal-content h3 {
            color: #4a2c2a;
            margin-bottom: 10px;
        }
        .modal-content p {
            color: #666;
            margin-bottom: 20px;
        }
        .btn-close-modal {
            background: #4a2c2a;
            color: #f3e6d4;
            border: none;
            padding: 10px 25px;
            border-radius: 30px;
            cursor: pointer;
            font-family: 'Tajawal', sans-serif;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: scale(0.9); }
            to { opacity: 1; transform: scale(1); }
        }
    </style> -->
</head>
<body class="has-site-layout">
    <?php $active_page = 'booking'; include __DIR__ . '/partials/navbar.php'; ?>
    <div class="site-page-main" style="display:flex; justify-content:center; align-items:center; padding: 30px 15px;">
    <div class="app">

        <section class="hero">
            <div class="hero-content">
                <h1><?php echo ($booking_type == 'offer') ? 'أكمل حجز العرض' : 'أكمل حجز الغرفة'; ?></h1>
                <p>حدد تاريخ الإقامة وعدد النزلاء وأكمل عملية الحجز</p>
            </div>

            <form method="POST" action="/Hotel_/make_booking.php" class="form" id="bookingForm">
                <?php csrf_token_field(); ?>
                <fieldset class="form-grid">
                    <!-- اختيار العنصر (غرفة أو عرض) -->
                    <div class="form-group">
                        <label><i class="fa-solid <?php echo ($booking_type == 'offer') ? 'fa-tags' : 'fa-bed'; ?>"></i> 
                            اختر <?php echo ($booking_type == 'offer') ? 'العرض' : 'الغرفة'; ?>
                        </label>
                        <select name="item_id" id="itemSelect" required>
                            <option value="">-- اختر --</option>
                            <?php while($item = $items_list->fetch_assoc()): ?>
                                <option value="<?php echo $item['id']; ?>" 
                                    data-price="<?php echo ($booking_type == 'offer') ? $item['discounted_price'] : $item['price']; ?>"
                                    <?php if ($booking_type == 'offer'): ?>
                                        data-original="<?php echo $item['original_price']; ?>"
                                        data-discount="<?php echo $item['discount_percentage']; ?>"
                                        data-start-date="<?php echo $item['start_date'] ?? ''; ?>"
                                        data-end-date="<?php echo $item['end_date'] ?? ''; ?>"
                                        data-stay-start="<?php echo $item['stay_start_date'] ?? ''; ?>"
                                        data-stay-end="<?php echo $item['stay_end_date'] ?? ''; ?>"
                                    <?php else: ?>
                                        data-title="<?php echo htmlspecialchars($item['title']); ?>"
                                    <?php endif; ?>
                                    data-title="<?php echo htmlspecialchars($item['title']); ?>"
                                    <?php echo ($selected_id == $item['id']) ? 'selected' : ''; ?>>
                                     <?php echo htmlspecialchars($item['title']); ?>
                                     <?php if ($booking_type == 'offer'): ?>
                                         <?php if (!empty($item['room_id']) && $item['original_price'] > 0): ?>
                                             - $<?php echo number_format($item['discounted_price'], 2); ?>
                                         <?php else: ?>
                                             - خصم <?php echo $item['discount_percentage']; ?>%
                                         <?php endif; ?>
                                     <?php else: ?>
                                         - $<?php echo number_format($item['price'], 2); ?>
                                     <?php endif; ?>
                                 </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <!-- تاريخ الدخول -->
                    <div class="form-group">
                        <label><i class="fa-solid fa-calendar-import"></i> تاريخ الدخول</label>
                        <input type="date" id="check_in" name="check_in" min="<?php echo $today; ?>" value="<?php echo isset($_GET['in']) ? htmlspecialchars($_GET['in']) : ''; ?>" required>
                    </div>

                    <!-- تاريخ الخروج -->
                    <div class="form-group">
                        <label><i class="fa-solid fa-calendar-export"></i> تاريخ الخروج</label>
                        <input type="date" id="check_out" name="check_out" value="<?php echo isset($_GET['out']) ? htmlspecialchars($_GET['out']) : ''; ?>" required>
                    </div>

                    <!-- عدد النزلاء -->
                    <div class="form-group">
                        <label><i class="fa-solid fa-users"></i> عدد النزلاء</label>
                        <div class="guests-input">
                            <button type="button" id="decrementGuests">-</button>
                            <input type="text" id="guestsCount" name="guests" value="1" readonly>
                            <button type="button" id="incrementGuests">+</button>
                        </div>
                        <div id="guestWarning" class="guest-warning">
                            <i class="fa-solid fa-warning"></i> <span id="warningText"></span>
                        </div>
                    </div>

                    <!-- حقول مخفية -->
                    <input type="hidden" name="booking_type" value="<?php echo $booking_type; ?>">
                    <input type="hidden" name="price" id="priceInput">
                    <input type="hidden" name="max_guests" id="maxGuests" value="<?php echo $max_guests; ?>">

                    <!-- زر الحجز -->
                    <div class="form-group btn-container">
                        <button type="submit" class="booking-btn" id="submitBtn">
                            <i class="fa-solid fa-check"></i> تأكيد الحجز
                        </button>
                    </div>
                </fieldset>
            </form>
            
            <a href="/Hotel_/<?php echo ($booking_type == 'offer') ? 'offers.php' : 'rooms.php'; ?>" style="display: inline-block; margin-top: 20px; color: #4a2c2a; text-decoration: none; text-align: center; width: 100%;">
                <i class="fa-solid fa-arrow-right"></i> العودة إلى <?php echo ($booking_type == 'offer') ? 'العروض' : 'قائمة الغرف'; ?>
            </a>
        </section>
    </div>
    </div>

    <?php include __DIR__ . '/partials/footer.php'; ?>

    <!-- Modal Dialog -->
    <div id="availabilityModal" class="custom-modal">
        <div class="modal-content">
            <i class="fa-solid fa-circle-xmark"></i>
            <h3>عذراً!</h3>
            <p id="availabilityMsg">الغرفة محجوزة في هذه التواريخ.</p>
            <button type="button" class="btn-close-modal" onclick="document.getElementById('availabilityModal').classList.remove('show')">حسناً، سأغير التواريخ</button>
        </div>
    </div>

   <!-- تعريف المتغيرات أولاً -->
<script>
    window.isLoggedIn = <?php echo isset($_SESSION['user_id']) ? 'true' : 'false'; ?>;
    window.currentBookingType = '<?php echo $booking_type; ?>';
    window.currentSelectedId = <?php echo $selected_id ?? 0; ?>;
    window.currentMaxGuests = <?php echo $max_guests ?? 2; ?>;
</script>

<!-- ثم استدعاء ملف JavaScript -->
<script src="/Hotel_/public/js/dialog.js"></script>
<script src="/Hotel_/public/js/booking.js?v=<?php echo time(); ?>"></script>
</body>
</html>