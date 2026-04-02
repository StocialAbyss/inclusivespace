const chatbotLauncher = document.getElementById("chatbotLauncher");
const chatbotPanel = document.getElementById("chatbotPanel");
const chatbotClose = document.getElementById("chatbotClose");
const chatbotForm = document.getElementById("chatbotForm");
const chatbotInput = document.getElementById("chatbotInput");
const chatbotMessages = document.getElementById("chatbotMessages");
const chatbotStatus = document.getElementById("chatbotStatus");
const chatbotSend = document.getElementById("chatbotSend");

const CHATBOT_STORAGE_KEY = "inclusiveSpaceChatStateV1";
const chatHistory = [];
const chatTranscript = [];

function persistChatState() {
    try {
        const payload = {
            open: chatbotPanel ? !chatbotPanel.hidden : false,
            history: chatHistory.slice(-6),
            transcript: chatTranscript.slice(-20)
        };
        localStorage.setItem(CHATBOT_STORAGE_KEY, JSON.stringify(payload));
    } catch (error) {
        // Ignore storage errors gracefully.
    }
}

function restoreChatState() {
    if (!chatbotMessages) {
        return;
    }

    try {
        const raw = localStorage.getItem(CHATBOT_STORAGE_KEY);
        if (!raw) {
            return;
        }

        const saved = JSON.parse(raw);
        const savedTranscript = Array.isArray(saved?.transcript) ? saved.transcript : [];
        const savedHistory = Array.isArray(saved?.history) ? saved.history : [];
        const shouldOpen = Boolean(saved?.open);

        if (savedTranscript.length > 0) {
            chatbotMessages.innerHTML = "";
            chatTranscript.length = 0;
            chatHistory.length = 0;

            savedTranscript.forEach((entry) => {
                const role = entry?.role === "user" ? "user" : "assistant";
                const text = typeof entry?.text === "string" ? entry.text : "";
                const rooms = Array.isArray(entry?.rooms) ? entry.rooms : [];
                const bookingItems = Array.isArray(entry?.bookingItems) ? entry.bookingItems : [];

                if (!text.trim()) {
                    return;
                }

                appendMessage(role, text, rooms, bookingItems, false);
                chatTranscript.push({ role, text, rooms, bookingItems });
            });
        }

        if (savedHistory.length > 0) {
            savedHistory.forEach((entry) => {
                if (!entry || (entry.role !== "assistant" && entry.role !== "user")) {
                    return;
                }
                const content = typeof entry.content === "string" ? entry.content.trim() : "";
                if (!content) {
                    return;
                }
                chatHistory.push({ role: entry.role, content });
            });
        } else if (chatTranscript.length > 0) {
            chatTranscript.forEach((entry) => {
                chatHistory.push({ role: entry.role, content: entry.text });
            });
        }

        while (chatHistory.length > 6) {
            chatHistory.shift();
        }

        if (shouldOpen) {
            setChatbotOpen(true);
        }
    } catch (error) {
        // Ignore invalid saved state.
    }
}

function setChatbotOpen(isOpen) {
    if (!chatbotLauncher || !chatbotPanel) {
        return;
    }

    chatbotLauncher.setAttribute("aria-expanded", isOpen ? "true" : "false");
    chatbotPanel.hidden = !isOpen;
    document.dispatchEvent(new CustomEvent("chatbot:toggle", { detail: { open: isOpen } }));
    persistChatState();

    if (isOpen && chatbotInput) {
        chatbotInput.focus();
    }
}

function appendMessage(role, text, rooms = [], bookingItems = [], persist = true) {
    if (!chatbotMessages) {
        return;
    }

    const message = document.createElement("div");
    message.className = `chatbot-message chatbot-message-${role}`;

    const paragraph = document.createElement("p");
    paragraph.className = "mb-0";
    paragraph.textContent = text;
    message.appendChild(paragraph);

    if (role === "assistant" && Array.isArray(rooms) && rooms.length > 0) {
        const roomList = document.createElement("div");
        roomList.className = "chatbot-room-list";

        rooms.forEach((room) => {
            const card = document.createElement("a");
            card.className = "chatbot-room-card";
            card.href = room.booking_url || `book_room.php?room_id=${room.id}`;

            const equipment = Array.isArray(room.equipment) && room.equipment.length > 0
                ? room.equipment.join(", ")
                : "No equipment listed";
            const availabilityNote = typeof room.availability_note === "string" && room.availability_note.trim() !== ""
                ? room.availability_note.trim()
                : "Open the booking page to confirm availability.";

            card.innerHTML = `
                <strong>${room.name || "Room"}</strong>
                <span>Capacity: ${Number(room.capacity || 0)} pax</span>
                <span>$${Number(room.hourly_rate || 0).toFixed(2)}/hr</span>
                <span>${equipment}</span>
                <span>${availabilityNote}</span>
            `;

            roomList.appendChild(card);
        });

        message.appendChild(roomList);
    }

    if (role === "assistant" && Array.isArray(bookingItems) && bookingItems.length > 0) {
        const bookingList = document.createElement("div");
        bookingList.className = "chatbot-room-list";

        bookingItems.forEach((item) => {
            const card = document.createElement("a");
            card.className = "chatbot-room-card";
            card.href = item.link_url || "#";

            card.innerHTML = `
                <strong>${item.title || "Booking"}</strong>
                <span>${item.subtitle || "Booking details"}</span>
                <span>Status: ${item.status || "Pending"}</span>
                <span>Open booking details</span>
            `;

            bookingList.appendChild(card);
        });

        message.appendChild(bookingList);
    }

    chatbotMessages.appendChild(message);
    chatbotMessages.scrollTop = chatbotMessages.scrollHeight;

    if (persist) {
        chatTranscript.push({ role, text, rooms, bookingItems });
        while (chatTranscript.length > 20) {
            chatTranscript.shift();
        }
        persistChatState();
    }
}

async function handleChatSubmit(event) {
    event.preventDefault();
    if (!chatbotInput || !chatbotStatus || !chatbotSend) {
        return;
    }

    const message = chatbotInput.value.trim();
    if (!message) {
        chatbotStatus.textContent = "Enter a message before sending.";
        return;
    }

    appendMessage("user", message);
    chatHistory.push({ role: "user", content: message });
    persistChatState();
    chatbotInput.value = "";
    chatbotSend.disabled = true;
    chatbotStatus.textContent = "Thinking...";

    try {
        const response = await fetch("actions/chat/process_chat.php", {
            method: "POST",
            headers: {
                "Content-Type": "application/json"
            },
            body: JSON.stringify({
                message,
                history: chatHistory.slice(-6)
            })
        });

        const data = await response.json();
        const reply = typeof data.reply === "string" && data.reply.trim() !== ""
            ? data.reply.trim()
            : "I could not generate a response right now.";
        const rooms = Array.isArray(data.suggested_rooms) ? data.suggested_rooms : [];
        const bookingItems = Array.isArray(data.booking_items) ? data.booking_items : [];

        appendMessage("assistant", reply, rooms, bookingItems);
        chatHistory.push({ role: "assistant", content: reply });

        while (chatHistory.length > 6) {
            chatHistory.shift();
        }

        persistChatState();
        chatbotStatus.textContent = "Ask another question or refine the room criteria.";
    } catch (error) {
        chatbotStatus.textContent = "The chatbot request failed. Please try again.";
        appendMessage("assistant", "I could not reach the server just now. Please try again in a moment.");
    } finally {
        chatbotSend.disabled = false;
    }
}

if (chatbotLauncher && chatbotPanel) {
    chatbotLauncher.addEventListener("click", () => {
        setChatbotOpen(chatbotPanel.hidden);
    });
}

if (chatbotClose) {
    chatbotClose.addEventListener("click", () => {
        setChatbotOpen(false);
    });
}

if (chatbotForm) {
    chatbotForm.addEventListener("submit", handleChatSubmit);
}

if (chatbotInput && chatbotForm) {
    chatbotInput.addEventListener("keydown", (event) => {
        if (event.key !== "Enter" || event.shiftKey) {
            return;
        }

        event.preventDefault();
        chatbotForm.requestSubmit();
    });
}

restoreChatState();
