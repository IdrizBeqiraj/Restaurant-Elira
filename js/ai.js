document.addEventListener('DOMContentLoaded', function() {
    const chatbotToggle   = document.getElementById('chatbotToggle');
    const chatbotWindow   = document.getElementById('chatbotWindow');
    const chatbotClose    = document.getElementById('chatbotClose');
    const chatbotMessages = document.getElementById('chatbotMessages');
    const chatbotInput    = document.getElementById('chatbotInput');
    const chatbotSend     = document.getElementById('chatbotSend');
    const quickReplies    = document.querySelectorAll('.quick-reply');

        // Sigurohemi qe elementet ekzistojne
        if (!chatbotWindow || !chatbotMessages || !chatbotInput) {
            console.error('Chatbot elements not found in DOM.');
            return;
        }

        // Toggle chatbot window
        if (chatbotToggle) {
            chatbotToggle.addEventListener('click', function() {
                chatbotWindow.classList.toggle('active');
            });
        }

        // Close chatbot window
        if (chatbotClose) {
            chatbotClose.addEventListener('click', function() {
                chatbotWindow.classList.remove('active');
            });
        }

        // Send message function
        function sendMessage() {
            const message = chatbotInput.value.trim();
            if (message === '') return;

            // Add user message
            addMessage(message, 'user');
            chatbotInput.value = '';

            // Simulate bot response
            setTimeout(() => {
                const botResponse = getBotResponse(message);
                addMessage(botResponse, 'bot');
            }, 1000);
        }

        // Send message on button click
        if (chatbotSend) {
            chatbotSend.addEventListener('click', sendMessage);
        }

        // Send message on Enter key
        chatbotInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault(); // mos lejo submit form
                sendMessage();
            }
        });

        // Quick replies
        quickReplies.forEach(reply => {
            reply.addEventListener('click', function() {
                const message = this.getAttribute('data-reply') || '';
                if (message === '') return;

                addMessage(message, 'user');

                setTimeout(() => {
                    const botResponse = getBotResponse(message);
                    addMessage(botResponse, 'bot');
                }, 1000);
            });
        });

        // Add message to chat
        function addMessage(text, sender) {
            const messageDiv = document.createElement('div');
            messageDiv.classList.add('message');
            messageDiv.classList.add(sender === 'user' ? 'user-message' : 'bot-message');
            messageDiv.textContent = text;

            chatbotMessages.appendChild(messageDiv);
            chatbotMessages.scrollTop = chatbotMessages.scrollHeight;
        }

        // Bot response logic
        function getBotResponse(message) {
            const lowerMessage = message.toLowerCase();

            if (
                lowerMessage.includes('pershendetje') ||
                lowerMessage.includes('tungjatjeta') ||
                lowerMessage.includes('hello') ||
                lowerMessage.includes('hi')
            ) 
            {
                return 'Përshendetje! Si mund t\'ju ndihmoj sot?';
            } 
            else if (
                lowerMessage.includes('orar') ||
                lowerMessage.includes('hapur') ||
                lowerMessage.includes('kohe')
            ) 
            {
                return 'Restoranti është i hapur çdo ditë nga ora 10:00 deri ne 23:00. Te Premten dhe te Shtunen kemi muzike te gjalle!';
            }
             else if (
                lowerMessage.includes('meny') ||
                lowerMessage.includes('ushqim') ||
                lowerMessage.includes('gatim')
            )
             {
                return 'Ne ofrojme gatime tradicionale te Suharekës. Disa nga specialitetet tona jane Tave, Jani me Fasule dhe Krem Karamele. Ju lutem shikoni faqen e menyse për më shumë detaje është në navbar (Fillim te faqes) .';
            } 
            else if (
                lowerMessage.includes('rezervim') ||
                lowerMessage.includes('tavoline') ||
                lowerMessage.includes('rezervo')
            )
             {
                return 'Për të rezervuar nje tavolinë, mundeni të përdorni formularin në faqe, të na telefononi në +383-49-123-456, ose të më tregoni datën dhe kohën që dëshironi.';
            }
             else if (
                lowerMessage.includes('lokacion') ||
                lowerMessage.includes('adresë') ||
                lowerMessage.includes('ku jeni')
            )
             {
                return 'Restoranti Elira ndodhet në qender te Suharekës, pranë stadiumit. Adresa e sakte eshte Rruga e Lirise, Nr. 15, Suhareke.';
            } else if (
                lowerMessage.includes('faleminderit') ||
                lowerMessage.includes('rrofsh') ||
                lowerMessage.includes('thanks')
            ) {
                return 'Faleminderit qe na kontaktuat! Ju urojmë një ditë te mbarë!';
            } else {
                return 'Me falni, nuk kuptova plotesisht pyetjen tuaj. Mund te me pyesni per orarin, menyne, rezervimet ose lokacionin.';
            }
        }
    });
