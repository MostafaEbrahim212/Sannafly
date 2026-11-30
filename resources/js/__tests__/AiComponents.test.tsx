import React from 'react';
import { describe, expect, it, vi } from 'vitest';
import { render, screen, fireEvent } from '@testing-library/react';
import AIChatWindow from '@/Components/AI/AIChatWindow';
import AIUsageIndicator from '@/Components/AI/AIUsageIndicator';

describe('AI Components', () => {
    it('renders AIChatWindow with suggested prompts and triggers send', () => {
        const onSend = vi.fn();
        render(
            <AIChatWindow
                locale="en"
                conversations={[{ id: 1, ai_agent_id: 1, title: 'Sales Review' }]}
                activeConversationId={null}
                messages={[]}
                suggestedPrompts={['Analyze my sales today']}
                sending={false}
                onSelectConversation={vi.fn()}
                onNewConversation={vi.fn()}
                onSendMessage={onSend}
                title="Merchant AI Assistant"
            />
        );

        expect(screen.getByText('Merchant AI Assistant')).toBeInTheDocument();
        expect(screen.getByText('Sales Review')).toBeInTheDocument();

        fireEvent.click(screen.getByText('Analyze my sales today'));
        expect(onSend).toHaveBeenCalledWith('Analyze my sales today');
    });

    it('renders AIUsageIndicator in Arabic RTL mode', () => {
        render(
            <AIUsageIndicator
                locale="ar"
                usage={{
                    messages_used: 25,
                    messages_limit: 100,
                    tokens_used: 12000,
                    tokens_limit: 150000,
                    estimated_cost: 0.05,
                }}
            />
        );

        expect(screen.getByText('استهلاك الذكاء الاصطناعي الشهري')).toBeInTheDocument();
    });
});
