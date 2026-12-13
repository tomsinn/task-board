import { Play } from 'lucide-react';
import { useState } from 'react';
import { GlobalTimerRunning } from '@/components/time-tracking/global-timer-running';
import { TimerStartForm } from '@/components/time-tracking/timer-start-form';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { useLiveTimer } from '@/hooks/use-live-timer';
import { usePermission } from '@/hooks/use-permission';

/**
 * Header widget that surfaces the live timer on every page: a running
 * clock with a stop button while a timer is active, otherwise a trigger
 * that opens the quick-start dialog. Hidden entirely for users who
 * cannot create time entries.
 */
export function GlobalTimerWidget() {
    const {
        activeTimer,
        timerProjects,
        formattedElapsed,
        isStarting,
        isStopping,
        startTimer,
        stopTimer,
    } = useLiveTimer();
    const { can } = usePermission();
    const [dialogOpen, setDialogOpen] = useState(false);

    if (activeTimer !== null) {
        return (
            <GlobalTimerRunning
                entry={activeTimer}
                formattedElapsed={formattedElapsed}
                isStopping={isStopping}
                onStop={can('time-entries.update') ? stopTimer : undefined}
            />
        );
    }

    if (!can('time-entries.create')) {
        return null;
    }

    return (
        <Dialog open={dialogOpen} onOpenChange={setDialogOpen}>
            <DialogTrigger asChild>
                <Button
                    variant="ghost"
                    size="sm"
                    data-testid="global-timer-start-trigger"
                >
                    <Play className="size-4" />
                    <span className="hidden lg:inline">Start timer</span>
                </Button>
            </DialogTrigger>
            <DialogContent className="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Start timer</DialogTitle>
                    <DialogDescription>
                        Track time against a project and task. Any currently
                        running timer will be stopped.
                    </DialogDescription>
                </DialogHeader>
                <TimerStartForm
                    projects={timerProjects}
                    isStarting={isStarting}
                    onStart={(payload, onStarted) =>
                        startTimer(payload, () => {
                            setDialogOpen(false);
                            onStarted?.();
                        })
                    }
                />
            </DialogContent>
        </Dialog>
    );
}
