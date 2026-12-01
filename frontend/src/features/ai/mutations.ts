import { useMutation } from '@tanstack/react-query'
import * as aiApi from './api'

export function useGenerateDescription() {
  return useMutation({ mutationFn: aiApi.generateDescription })
}

export function useSuggestPriority() {
  return useMutation({ mutationFn: aiApi.suggestPriority })
}

export function useBreakdownSubtasks() {
  return useMutation({ mutationFn: aiApi.breakdownSubtasks })
}

export function useSummarizeProject() {
  return useMutation({ mutationFn: aiApi.summarizeProject })
}

export function useProjectRisks() {
  return useMutation({ mutationFn: aiApi.getProjectRisks })
}
