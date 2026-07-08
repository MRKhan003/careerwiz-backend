<?php

namespace App\Http\Controllers;

use App\Services\CompanyDocumentService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;

class CompanyDocumentController extends Controller
{
    protected $companyDocumentService;

    public function __construct(CompanyDocumentService $companyDocumentService)
    {
        $this->companyDocumentService = $companyDocumentService;
    }

    public function index(): JsonResponse
    {
        try {
            $documents = $this->companyDocumentService->getAllActiveDocuments();
            
            return response()->json([
                'success' => true,
                'data' => $documents,
                'message' => 'Company documents retrieved successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve company documents',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function getByType(string $type): JsonResponse
    {
        try {
            $document = $this->companyDocumentService->getDocumentByType($type);
            
            if (!$document) {
                return response()->json([
                    'success' => false,
                    'message' => 'Document not found'
                ], 404);
            }

            // Extract the specific document type from the documents field
            $documentData = $document['data'];
            $specificDocument = null;
            
            if (isset($documentData['documents'][$type])) {
                $specificDocument = [
                    'type' => $type,
                    'title' => $documentData['documents'][$type]['title'] ?? null,
                    'content' => $documentData['documents'][$type]['content'] ?? null,
                ];
            }

            return response()->json([
                'success' => true,
                'data' => $specificDocument,
                'message' => 'Document retrieved successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve document',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function store(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'documents' => 'required|array',
                'documents.privacy_policy' => 'sometimes|array',
                'documents.privacy_policy.title' => 'sometimes|string|max:255',
                'documents.privacy_policy.content' => 'sometimes|string',
                'documents.terms_conditions' => 'sometimes|array',
                'documents.terms_conditions.title' => 'sometimes|string|max:255',
                'documents.terms_conditions.content' => 'sometimes|string',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $documentData = [
                'documents' => $request->documents,
            ];

            $document = $this->companyDocumentService->createDocument($documentData);

            return response()->json([
                'success' => true,
                'data' => $document,
                'message' => 'Company documents created successfully'
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to create company documents',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function update(Request $request, string $id): JsonResponse
    {
        try {
            $document = $this->companyDocumentService->getDocumentById($id);
            
            if (!$document) {
                return response()->json([
                    'success' => false,
                    'message' => 'Document not found'
                ], 404);
            }

            $validator = Validator::make($request->all(), [
                'documents' => 'sometimes|array',
                'documents.privacy_policy' => 'sometimes|array',
                'documents.privacy_policy.title' => 'sometimes|string|max:255',
                'documents.privacy_policy.content' => 'sometimes|string',
                'documents.terms_conditions' => 'sometimes|array',
                'documents.terms_conditions.title' => 'sometimes|string|max:255',
                'documents.terms_conditions.content' => 'sometimes|string',
                'is_active' => 'sometimes|boolean',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $updateData = $request->only(['documents', 'is_active']);
            $this->companyDocumentService->updateDocument($id, $updateData);

            $updatedDocument = $this->companyDocumentService->getDocumentById($id);

            return response()->json([
                'success' => true,
                'data' => $updatedDocument,
                'message' => 'Company documents updated successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update company documents',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function show(string $id): JsonResponse
    {
        try {
            $document = $this->companyDocumentService->getDocumentById($id);
            
            if (!$document) {
                return response()->json([
                    'success' => false,
                    'message' => 'Document not found'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => $document,
                'message' => 'Document retrieved successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve document',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function destroy(string $id): JsonResponse
    {
        try {
            $document = $this->companyDocumentService->getDocumentById($id);
            
            if (!$document) {
                return response()->json([
                    'success' => false,
                    'message' => 'Document not found'
                ], 404);
            }

            $this->companyDocumentService->deleteDocument($id);

            return response()->json([
                'success' => true,
                'message' => 'Company document deleted successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete company document',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function deactivate(string $id): JsonResponse
    {
        try {
            $document = $this->companyDocumentService->getDocumentById($id);
            
            if (!$document) {
                return response()->json([
                    'success' => false,
                    'message' => 'Document not found'
                ], 404);
            }

            $this->companyDocumentService->deactivateDocument($id);
            $updatedDocument = $this->companyDocumentService->getDocumentById($id);

            return response()->json([
                'success' => true,
                'data' => $updatedDocument,
                'message' => 'Company document deactivated successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to deactivate company document',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
