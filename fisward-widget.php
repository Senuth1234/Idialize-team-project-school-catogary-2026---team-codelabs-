<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FISWaRd AI Test</title>
    <style>
        /* Floating Toggle Button */
        #fisward-toggle {
            position: fixed;
            bottom: 25px;
            right: 25px;
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background-color: #000000;
            color: #FFD700;
            border: 2px solid #FFD700;
            font-size: 24px;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.25);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 9999;
            transition: transform 0.2s ease, background-color 0.2s ease;
        }

        #fisward-toggle:hover {
            transform: scale(1.08);
            background-color: #1a1a1a;
        }

        /* Chat Drawer Widget */
        #fisward-card {
            position: fixed;
            bottom: 95px;
            right: 25px;
            width: 360px;
            max-width: calc(100vw - 40px);
            height: 500px;
            max-height: calc(100vh - 120px);
            background-color: #ffffff;
            border: 2px solid #FFD700;
            border-radius: 14px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.18);
            display: none;
            flex-direction: column;
            overflow: hidden;
            z-index: 9998;
            font-family: system-ui, -apple-system, sans-serif;
        }

        #fisward-card.active {
            display: flex;
        }

        /* Widget Header */
        .fisward-header {
            background-color: #000000;
            color: #ffffff;
            padding: 14px 16px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2px solid #FFD700;
        }

        .fisward-header-title {
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: bold;
            font-size: 16px;
        }

        .fisward-badge {
            background-color: #FFD700;
            color: #000000;
            font-size: 10px;
            font-weight: 900;
            padding: 2px 6px;
            border-radius: 4px;
            text-transform: uppercase;
        }

        .fisward-close-btn {
            background: none;
            border: none;
            color: #ffffff;
            font-size: 20px;
            cursor: pointer;
            padding: 0;
            line-height: 1;
        }

        /* Chat Log Area */
        .fisward-chat-log {
            flex: 1;
            padding: 16px;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            gap: 12px;
            background-color: #fdfbf5;
        }

        .fisward-msg {
            max-width: 80%;
            padding: 10px 14px;
            border-radius: 12px;
            font-size: 14px;
            line-height: 1.4;
            word-wrap: break-word;
        }

        .fisward-msg.user {
            align-self: flex-end;
            background-color: #000000;
            color: #ffffff;
            border-bottom-right-radius: 2px;
        }

        .fisward-msg.agent {
            align-self: flex-start;
            background-color: #ffffff;
            color: #000000;
            border: 1.5px solid #FFD700;
            border-bottom-left-radius: 2px;
        }

        /* Typing indicator */
        .fisward-typing {
            align-self: flex-start;
            font-size: 12px;
            color: #777;
            font-style: italic;
            display: none;
        }

        /* Input Controls */
        .fisward-input-area {
            display: flex;
            padding: 12px;
            border-top: 1px solid #e5e5e5;
            background-color: #ffffff;
            gap: 8px;
        }

        .fisward-input {
            flex: 1;
            border: 1px solid #ccc;
            border-radius: 8px;
            padding: 10px 12px;
            font-size: 14px;
            outline: none;
            transition: border-color 0.2s;
        }

        .fisward-input:focus {
            border-color: #000000;
        }

        .fisward-send-btn {
            background-color: #00d400;
            color: #ffffff;
            border: none;
            border-radius: 8px;
            padding: 0 16px;
            font-weight: bold;
            cursor: pointer;
            transition: opacity 0.2s;
        }

        .fisward-send-btn:hover {
            opacity: 0.9;
        }
    </style>
</head>
<body>

    <!-- Toggle Button -->
    <button id="fisward-toggle" aria-label="Open FISWaRd AI">⚡</button>

    <!-- Chat Card Container -->
    <div id="fisward-card">
        <div class="fisward-header">
            <div class="fisward-header-title">
                <span>🤖 FISWaRd</span>
                <span class="fisward-badge">AGENT</span>
            </div>
            <button class="fisward-close-btn" id="fisward-close">&times;</button>
        </div>

        <div class="fisward-chat-log" id="fisward-log">
            <div class="fisward-msg agent">
                Hey! I'm <strong>FISWaRd</strong>, your site assistant. What can I help you do today?
            </div>
            <div class="fisward-typing" id="fisward-typing">FISWaRd is thinking...</div>
        </div>

        <form class="fisward-input-area" id="fisward-form">
            <input type="text" class="fisward-input" id="fisward-input" placeholder="Type a command or question..." autocomplete="off" required />
            <button type="submit" class="fisward-send-btn">Send</button>
        </form>
    </div>

    <script>
        const toggleBtn = document.getElementById('fisward-toggle');
        const closeBtn  = document.getElementById('fisward-close');
        const card      = document.getElementById('fisward-card');
        const chatLog   = document.getElementById('fisward-log');
        const form      = document.getElementById('fisward-form');
        const input     = document.getElementById('fisward-input');
        const typing    = document.getElementById('fisward-typing');

        // Toggle Open / Close
        toggleBtn.addEventListener('click', () => card.classList.toggle('active'));
        closeBtn.addEventListener('click', () => card.classList.remove('active'));

        // Append message helper
        function appendMessage(text, sender) {
            const msgNode = document.createElement('div');
            msgNode.className = `fisward-msg ${sender}`;
            msgNode.innerHTML = text; // supports simple HTML
            chatLog.insertBefore(msgNode, typing);
            chatLog.scrollTop = chatLog.scrollHeight;
        }

        // Handle Send
        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            const text = input.value.trim();
            if (!text) return;

            appendMessage(text, 'user');
            input.value = '';

            // Show typing indicator
            typing.style.display = 'block';
            chatLog.scrollTop = chatLog.scrollHeight;

            try {
                // Connect to backend API endpoint
                const res = await fetch('fisward_api.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ message: text })
                });
                
                const data = await res.json();
                typing.style.display = 'none';

                if (data.reply) {
                    appendMessage(data.reply, 'agent');
                } else {
                    appendMessage("Sorry, I encountered an issue.", 'agent');
                }
            } catch (err) {
                typing.style.display = 'none';
                // Fallback demo echo while backend is setup
                appendMessage(`Received: "<em>${text}</em>". Backend integration needed!`, 'agent');
            }
        });
    </script>
</body>
</html>