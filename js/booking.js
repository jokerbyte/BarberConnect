/* =====================================
   BARBERCONNECT
   BOOKING JAVASCRIPT
===================================== */

// REPLACE THIS WITH THE BARBERSHOP'S
// REAL WHATSAPP NUMBER.
// Format: country code + number.
// Example: 254712345678

const WHATSAPP_NUMBER = "254700000000";


document.addEventListener("DOMContentLoaded", function () {

    const bookingForm = document.getElementById("bookingForm");

    const bookingMessage = document.getElementById("bookingMessage");

    const bookingDate = document.getElementById("bookingDate");


    // 1. PREVENT PAST DATES

    if (bookingDate) {

        const today = new Date();

        const year = today.getFullYear();

        const month = String(today.getMonth() + 1).padStart(2, "0");

        const day = String(today.getDate()).padStart(2, "0");

        const minimumDate = `${year}-${month}-${day}`;

        bookingDate.setAttribute("min", minimumDate);

    }


    // 2. BOOKING FORM SUBMISSION

    if (bookingForm) {

        bookingForm.addEventListener("submit", function (event) {

            event.preventDefault();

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


            // 3. BASIC VALIDATION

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


            // 4. CREATE WHATSAPP MESSAGE

            const message = `
BARBERCONNECT - BOOKING REQUEST

Name: ${customerName}

Phone: ${customerPhone}

Service: ${service}

Preferred Date: ${date}

Preferred Time: ${time}

Additional Notes: ${notes || "None"}

Please confirm my appointment. Thank you!
            `;


            // 5. CREATE WHATSAPP URL

            const whatsappURL =
                "https://wa.me/" +
                WHATSAPP_NUMBER +
                "?text=" +
                encodeURIComponent(message);


            // 6. OPEN WHATSAPP

            bookingMessage.textContent =
                "Opening WhatsApp to send your booking request...";

            window.open(whatsappURL, "_blank");

        });

    }

});
