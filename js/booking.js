/* =====================================
   BARBERCONNECT
   DATABASE BOOKING SYSTEM
   VERSION 2.0
===================================== */

const API_URL = "/backend/api/bookings.php";

document.addEventListener("DOMContentLoaded", function () {

    const bookingForm = document.getElementById("bookingForm");
    const bookingMessage = document.getElementById("bookingMessage");
    const bookingDate = document.getElementById("bookingDate");

    if (!bookingForm || !bookingMessage) return;

    const submitButton = bookingForm.querySelector(
        'button[type="submit"]'
    );

    // 1. PREVENT PAST DATES

    if (bookingDate) {
        const today = new Date();

        const year = today.getFullYear();
        const month = String(today.getMonth() + 1).padStart(2, "0");
        const day = String(today.getDate()).padStart(2, "0");

        bookingDate.min = `${year}-${month}-${day}`;
    }

    // 2. SUBMIT BOOKING

    bookingForm.addEventListener("submit", async function (event) {

        event.preventDefault();

        bookingMessage.textContent = "";
        bookingMessage.style.color = "";

        const customerName =
            document.getElementById("customerName").value.trim();

        const customerPhone =
            document.getElementById("customerPhone").value.trim();

        const service =
            document.getElementById("service").value;

        const date =
            document.getElementById("bookingDate").value;

        const time =
            document.getElementById("bookingTime").value;

        const notes =
            document.getElementById("notes").value.trim();

        // 3. VALIDATION

        if (!customerName || !customerPhone || !service || !date || !time) {
            bookingMessage.textContent =
                "Please complete all required fields.";
            return;
        }

        if (!/^[0-9+\s()-]{7,20}$/.test(customerPhone)) {
            bookingMessage.textContent =
                "Please enter a valid phone number.";
            return;
        }

        if (bookingDate && date < bookingDate.min) {
            bookingMessage.textContent =
                "Please select today or a future date.";
            return;
        }

        // 4. PREPARE FORM DATA

        const formData = new FormData();

        formData.append("customer_name", customerName);
        formData.append("phone", customerPhone);
        formData.append("service", service);
        formData.append("booking_date", date);
        formData.append("booking_time", time);
        formData.append("message", notes);

        // 5. SEND TO PHP API

        try {

            submitButton.disabled = true;
            submitButton.textContent = "Submitting...";

            bookingMessage.textContent =
                "Sending your booking request...";

            const response = await fetch(API_URL, {
                method: "POST",
                body: formData
            });

            const result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error(
                    result.message || "Booking submission failed."
                );
            }

            // 6. GENERATE BRANDED REFERENCE

            const bookingReference =
                "BC-" + String(result.booking_id).padStart(4, "0");

            bookingMessage.innerHTML = `
                <div style="
                    padding: 18px;
                    margin-top: 15px;
                    border: 1px solid #d4af37;
                    border-radius: 8px;
                    background: #111;
                    color: white;
                ">
                    <h3 style="color: #d4af37;">
                        Booking Request Received!
                    </h3>

                    <p>Your booking reference:</p>

                    <h2 style="color: #d4af37;">
                        ${bookingReference}
                    </h2>

                    <p>
                        Keep this reference and your phone number
                        to check your booking status.
                    </p>

                    <a href="booking-status.html"
                       style="color: #d4af37;">
                        Track Your Booking
                    </a>
                </div>
            `;

            bookingForm.reset();

        } catch (error) {

            bookingMessage.textContent =
                error.message === "Failed to fetch"
                    ? "Unable to reach the booking server. Please try again."
                    : error.message;

            bookingMessage.style.color = "#dc2626";

            console.error("Booking error:", error);

        } finally {

            submitButton.disabled = false;
            submitButton.textContent = "Send Booking Request";

        }

    });

});
