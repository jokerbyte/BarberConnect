/* =====================================
   BARBERCONNECT
   CUSTOMER BOOKING TRACKER
   VERSION 2.0
===================================== */

document.addEventListener("DOMContentLoaded", function () {

    const statusForm = document.getElementById("statusForm");
    const result = document.getElementById("result");

    if (!statusForm || !result) return;

    statusForm.addEventListener("submit", async function (event) {

        event.preventDefault();

        result.textContent = "Checking your appointment...";

        const formData = new FormData(statusForm);

        try {

            const response = await fetch(
                "backend/api/booking-status.php",
                {
                    method: "POST",
                    body: formData
                }
            );

            const data = await response.json();

            if (!response.ok || !data.success) {
                throw new Error(
                    data.message || "Booking lookup failed."
                );
            }

            // GET BOOKING DETAILS

            const booking = data.booking;

            const status = booking.status.toLowerCase();

            const statusColors = {
                pending: "#f0c75e",
                confirmed: "#4caf50",
                rejected: "#ff7070"
            };

            const statusColor =
                statusColors[status] || "#ffffff";

            // FORMAT DATE

            const appointmentDate = new Date(
                booking.booking_date + "T00:00:00"
            );

            const formattedDate =
                appointmentDate.toLocaleDateString("en-KE", {
                    day: "numeric",
                    month: "long",
                    year: "numeric"
                });

            // FORMAT TIME

            const [hours, minutes] =
                booking.booking_time.split(":");

            const appointmentTime = new Date();

            appointmentTime.setHours(
                Number(hours),
                Number(minutes)
            );

            const formattedTime =
                appointmentTime.toLocaleTimeString("en-KE", {
                    hour: "numeric",
                    minute: "2-digit",
                    hour12: true
                });

            // DISPLAY APPOINTMENT CARD

            const details = [
                ["Booking Reference", booking.reference],
                ["Customer", booking.customer_name],
                ["Service", booking.service],
                ["Appointment Date", formattedDate],
                ["Appointment Time", formattedTime]
            ];

            const card = document.createElement("div");

            card.style.cssText = `
                margin-top: 20px;
                padding: 22px;
                background: #111;
                color: white;
                border: 1px solid #d4af37;
                border-radius: 10px;
                text-align: left;
            `;

            const heading = document.createElement("h3");
            heading.textContent = "Appointment Details";
            heading.style.color = "#d4af37";
            card.appendChild(heading);

            const statusHeading = document.createElement("h2");
            statusHeading.textContent = status.toUpperCase();
            statusHeading.style.color = statusColor;
            statusHeading.style.margin = "15px 0";
            card.appendChild(statusHeading);

            details.forEach(function (detail) {

                const line = document.createElement("p");

                const label = document.createElement("strong");
                label.textContent = detail[0] + ": ";

                const value = document.createElement("span");
                value.textContent = detail[1];

                line.appendChild(label);
                line.appendChild(value);

                card.appendChild(line);

            });

            result.replaceChildren(card);

        } catch (error) {

            result.textContent = error.message;
            result.style.color = "#ff7070";

            console.error("Status lookup error:", error);

        }

    });

});
