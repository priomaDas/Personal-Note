
document.addEventListener("DOMContentLoaded", function () {

    const deleteButtons = document.querySelectorAll(".delete-note-btn");

    deleteButtons.forEach(function (button) {

        button.addEventListener("click", async function () {

            const noteId = this.dataset.id;

            const confirmDelete = confirm(
                "Are you sure you want to delete this note?"
            );

            if (!confirmDelete) return;

            const originalText = this.textContent;

            this.textContent = "Deleting...";
            this.disabled = true;

            try {

                const formData = new FormData();
                formData.append("id", noteId);

                const response = await fetch("delete_note.php", {
                    method: "POST",
                    body: formData
                });

                // প্রথমে response text হিসেবে পড়ব
                const responseText = await response.text();

                console.log("HTTP Status:", response.status);
                console.log("Server Response:", responseText);

                // তারপর JSON parse করব
                let result;

                try {
                    result = JSON.parse(responseText);
                } catch (parseError) {
                    throw new Error(
                        "Server did not return valid JSON. Check Console."
                    );
                }

                if (response.ok && result.success === true) {

                    const noteCard = document.getElementById(
                        "note-" + noteId
                    );

                    if (noteCard) {
                        noteCard.remove();
                    }

                    // Update total note count
                    const totalCount = document.getElementById(
                        "total-notes-count"
                    );

                    if (totalCount) {
                        totalCount.textContent = Math.max(
                            0,
                            parseInt(totalCount.textContent) - 1
                        );
                    }

                    // Update search result count
                    const searchCount = document.getElementById(
                        "search-result-count"
                    );

                    if (searchCount) {
                        searchCount.textContent = Math.max(
                            0,
                            parseInt(searchCount.textContent) - 1
                        );
                    }

                    alert(result.message);

                } else {

                    alert(result.message || "Unable to delete note.");

                    this.textContent = originalText;
                    this.disabled = false;
                }

            } catch (error) {

                console.error("Delete Error:", error);

                alert(error.message);

                this.textContent = originalText;
                this.disabled = false;
            }

        });

    });

});
