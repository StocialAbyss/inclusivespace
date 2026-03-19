<section class="chatbot-shell" aria-label="InclusiveSpace chatbot">
    <button
        class="chatbot-launcher"
        type="button"
        id="chatbotLauncher"
        aria-expanded="false"
        aria-controls="chatbotPanel">
        Ask InclusiveSpace AI
    </button>

    <div class="chatbot-panel shadow-lg" id="chatbotPanel" hidden>
        <div class="chatbot-panel-header">
            <div>
                <p class="chatbot-kicker mb-1">InclusiveSpace AI</p>
                <h2 class="h5 mb-0">Room help and booking answers</h2>
            </div>
            <button
                class="btn btn-sm btn-outline-light chatbot-close"
                type="button"
                id="chatbotClose"
                aria-label="Close chatbot">
                Close
            </button>
        </div>

        <div class="chatbot-messages" id="chatbotMessages" aria-live="polite">
            <article class="chatbot-message chatbot-message-assistant">
                <p class="mb-0">Ask me about booking steps, cancellation, accessibility features, or which room fits your needs.</p>
            </article>
        </div>

        <form class="chatbot-form" id="chatbotForm" novalidate>
            <label class="form-label chatbot-label" for="chatbotInput">Message</label>
            <textarea
                class="form-control chatbot-input"
                id="chatbotInput"
                rows="3"
                maxlength="600"
                placeholder="Example: Find an available room for 4 people with projector"></textarea>
            <div class="chatbot-actions">
                <p class="small text-muted mb-0" id="chatbotStatus">Read-only assistant. It recommends rooms and links you to booking.</p>
                <button class="btn btn-warning" type="submit" id="chatbotSend">Send</button>
            </div>
        </form>
    </div>
</section>
