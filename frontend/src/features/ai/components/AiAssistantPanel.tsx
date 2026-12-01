import { AlertTriangle, Check, Sparkles, X } from 'lucide-react'
import { useState } from 'react'
import { apiErrorCode, apiErrorMessage } from '@/api/client'
import { Alert, AlertDescription } from '@/components/ui/alert'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { useCreateIssue, useUpdateIssue } from '@/features/issues/mutations'
import type { Issue, IssuePriority } from '@/types/domain'
import { useBreakdownSubtasks, useGenerateDescription, useSuggestPriority } from '../mutations'

function aiErrorMessage(error: unknown): string {
  const code = apiErrorCode(error)
  if (code === 'ai_unavailable') return 'AI assistant is temporarily unavailable. Try again shortly.'
  if (code === 'ai_invalid_response') return "AI couldn't produce a usable suggestion. Try again."
  return apiErrorMessage(error, 'The AI assistant ran into a problem.')
}

export function AiAssistantPanel({ projectId, issue, priorities }: { projectId: number; issue: Issue; priorities: IssuePriority[] }) {
  const generateDescription = useGenerateDescription()
  const suggestPriority = useSuggestPriority()
  const breakdownSubtasks = useBreakdownSubtasks()
  const updateIssue = useUpdateIssue(projectId)
  const createIssue = useCreateIssue(projectId)

  const [descriptionSuggestion, setDescriptionSuggestion] = useState<string | null>(null)
  const [prioritySuggestion, setPrioritySuggestion] = useState<string | null>(null)
  const [subtaskSuggestions, setSubtaskSuggestions] = useState<Array<{ title: string; description?: string }> | null>(null)
  const [acceptedSubtasks, setAcceptedSubtasks] = useState<Set<number>>(new Set())

  const matchedPriority = prioritySuggestion ? priorities.find((p) => p.name === prioritySuggestion) : undefined

  return (
    <Card>
      <CardHeader>
        <CardTitle className="flex items-center gap-2 text-sm font-medium text-muted-foreground">
          <Sparkles className="size-4" />
          AI Assistant
        </CardTitle>
      </CardHeader>
      <CardContent className="space-y-4">
        <div className="flex flex-wrap gap-2">
          <Button
            size="sm"
            variant="outline"
            disabled={generateDescription.isPending}
            onClick={() => {
              setDescriptionSuggestion(null)
              generateDescription.mutate(issue.id, { onSuccess: (r) => setDescriptionSuggestion(r.description) })
            }}
          >
            {generateDescription.isPending ? 'Generating…' : 'Generate description'}
          </Button>
          <Button
            size="sm"
            variant="outline"
            disabled={suggestPriority.isPending}
            onClick={() => {
              setPrioritySuggestion(null)
              suggestPriority.mutate(issue.id, { onSuccess: (r) => setPrioritySuggestion(r.priority) })
            }}
          >
            {suggestPriority.isPending ? 'Thinking…' : 'Suggest priority'}
          </Button>
          <Button
            size="sm"
            variant="outline"
            disabled={breakdownSubtasks.isPending}
            onClick={() => {
              setSubtaskSuggestions(null)
              setAcceptedSubtasks(new Set())
              breakdownSubtasks.mutate(issue.id, { onSuccess: (r) => setSubtaskSuggestions(r.subtasks) })
            }}
          >
            {breakdownSubtasks.isPending ? 'Breaking down…' : 'Breakdown subtasks'}
          </Button>
        </div>

        {(generateDescription.isError || suggestPriority.isError || breakdownSubtasks.isError) && (
          <Alert variant="warning">
            <AlertTriangle />
            <AlertDescription>
              {aiErrorMessage(generateDescription.error ?? suggestPriority.error ?? breakdownSubtasks.error)}
            </AlertDescription>
          </Alert>
        )}

        {descriptionSuggestion && (
          <div className="space-y-2 rounded-md border border-dashed p-3">
            <Badge variant="secondary">AI suggestion — not saved yet</Badge>
            <p className="text-sm whitespace-pre-wrap">{descriptionSuggestion}</p>
            <div className="flex gap-2">
              <Button
                size="sm"
                onClick={() => {
                  updateIssue.mutate({ issueId: issue.id, payload: { description: descriptionSuggestion } })
                  setDescriptionSuggestion(null)
                }}
              >
                <Check className="size-4" /> Use this description
              </Button>
              <Button size="sm" variant="ghost" onClick={() => setDescriptionSuggestion(null)}>
                <X className="size-4" /> Discard
              </Button>
            </div>
          </div>
        )}

        {prioritySuggestion && (
          <div className="space-y-2 rounded-md border border-dashed p-3">
            <Badge variant="secondary">AI suggestion — not saved yet</Badge>
            <p className="text-sm">
              Suggested priority: <span className="font-medium">{prioritySuggestion}</span>
            </p>
            <div className="flex gap-2">
              <Button
                size="sm"
                disabled={!matchedPriority}
                onClick={() => {
                  if (matchedPriority) {
                    updateIssue.mutate({ issueId: issue.id, payload: { priority_id: matchedPriority.id } })
                  }
                  setPrioritySuggestion(null)
                }}
              >
                <Check className="size-4" /> Apply
              </Button>
              <Button size="sm" variant="ghost" onClick={() => setPrioritySuggestion(null)}>
                <X className="size-4" /> Discard
              </Button>
            </div>
          </div>
        )}

        {subtaskSuggestions && (
          <div className="space-y-2 rounded-md border border-dashed p-3">
            <Badge variant="secondary">AI suggestions — not saved yet</Badge>
            <ul className="space-y-2">
              {subtaskSuggestions.map((subtask, index) => (
                <li key={index} className="flex items-start justify-between gap-2 text-sm">
                  <div>
                    <p className="font-medium">{subtask.title}</p>
                    {subtask.description && <p className="text-xs text-muted-foreground">{subtask.description}</p>}
                  </div>
                  {acceptedSubtasks.has(index) ? (
                    <Badge variant="success">Added</Badge>
                  ) : (
                    <Button
                      size="sm"
                      variant="outline"
                      disabled={createIssue.isPending}
                      onClick={() => {
                        createIssue.mutate(
                          {
                            title: subtask.title,
                            description: subtask.description,
                            type: 'task',
                            status_id: issue.status?.id ?? 0,
                            parent_issue_id: issue.id,
                          },
                          { onSuccess: () => setAcceptedSubtasks((prev) => new Set(prev).add(index)) },
                        )
                      }}
                    >
                      Add as subtask
                    </Button>
                  )}
                </li>
              ))}
            </ul>
          </div>
        )}
      </CardContent>
    </Card>
  )
}
