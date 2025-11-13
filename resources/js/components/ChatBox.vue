<template>
    <div class="chat-wrapper">
        <h2 class="title">Ask Your Data</h2>

        <div class="chat-box">
            <div
                v-for="(msg, index) in messages"
                :key="index"
                class="message-row"
            >
                <div class="user-message" v-if="msg.type === 'user'">
                    {{ msg.text }}
                </div>
                <div class="bot-message" v-else>
                    <strong>AI:</strong> {{ msg.text }}
                </div>
            </div>
        </div>

        <input
            v-model="input"
            @keyup.enter="sendQuery"
            class="chat-input"
            placeholder="Type your question..."
        />

        <button @click="sendQuery" class="send-btn">Send</button>

        <ChartRenderer v-if="chartSpec" :chartSpec="chartSpec" />
    </div>
</template>

<script>
import axios from "axios";
import ChartRenderer from "./ChartRenderer.vue";

export default {
    components: { ChartRenderer },
    data() {
        return {
            input: "",
            messages: [],
            chartSpec: null,
        };
    },
    methods: {
        async sendQuery() {
            if (!this.input.trim()) return;

            this.messages.push({ type: "user", text: this.input });

            const queryText = this.input;
            this.input = "";

            const response = await axios.post("/api/query", {
                query: queryText,
            });

            this.messages.push({
                type: "bot",
                text: response.data.narrative,
            });

            this.chartSpec = response.data.chartSpec;
        },
    },
};
</script>

<style scoped>
.chat-wrapper {
    width: 600px;
    margin: auto;
    padding: 20px;
}
.chat-box {
    border: 1px solid #ddd;
    min-height: 200px;
    max-height: 300px;
    overflow-y: auto;
    padding: 10px;
    background: #fafafa;
    margin-bottom: 10px;
}
.user-message {
    background: #028697;
    color: white;
    padding: 8px 12px;
    border-radius: 8px;
    margin-bottom: 6px;
    margin-left: auto;
    width: fit-content;
}
.bot-message {
    background: #80c99c;
    color: black;
    padding: 8px 12px;
    border-radius: 8px;
    margin-bottom: 6px;
    width: fit-content;
}
.chat-input {
    width: 100%;
    padding: 10px;
    margin-bottom: 10px;
}
.send-btn {
    background: #028697;
    color: white;
    border: none;
    padding: 10px 18px;
    cursor: pointer;
    width: 100%;
}
</style>
