<?php

namespace Pterodactyl\Http\Controllers\Admin;

use Illuminate\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Pterodactyl\Models\User;
use Pterodactyl\Models\Model;
use Illuminate\Support\Collection;
use Illuminate\Http\RedirectResponse;
use Pterodactyl\Billing\Models\BillingWallet;
use Pterodactyl\Billing\Models\BillingProfile;
use Prologue\Alerts\AlertsMessageBag;
use Spatie\QueryBuilder\QueryBuilder;
use Illuminate\View\Factory as ViewFactory;
use Pterodactyl\Exceptions\DisplayException;
use Pterodactyl\Http\Controllers\Controller;
use Illuminate\Contracts\Translation\Translator;
use Pterodactyl\Services\Users\UserUpdateService;
use Pterodactyl\Traits\Helpers\AvailableLanguages;
use Pterodactyl\Services\Users\UserCreationService;
use Pterodactyl\Services\Users\UserDeletionService;
use Pterodactyl\Http\Requests\Admin\UserFormRequest;
use Pterodactyl\Http\Requests\Admin\NewUserFormRequest;
use Pterodactyl\Contracts\Repository\UserRepositoryInterface;

class UserController extends Controller
{
    use AvailableLanguages;

    /**
     * UserController constructor.
     */
    public function __construct(
        protected AlertsMessageBag $alert,
        protected UserCreationService $creationService,
        protected UserDeletionService $deletionService,
        protected Translator $translator,
        protected UserUpdateService $updateService,
        protected UserRepositoryInterface $repository,
        protected ViewFactory $view,
    ) {
    }

    /**
     * Display user index page.
     */
    public function index(Request $request): View
    {
        $users = QueryBuilder::for(
            User::query()->select('users.*')
                ->selectRaw('COUNT(DISTINCT(subusers.id)) as subuser_of_count')
                ->selectRaw('COUNT(DISTINCT(servers.id)) as servers_count')
                ->leftJoin('subusers', 'subusers.user_id', '=', 'users.id')
                ->leftJoin('servers', 'servers.owner_id', '=', 'users.id')
                ->groupBy('users.id')
        )
            ->allowedFilters(['username', 'email', 'uuid'])
            ->defaultSort('-root_admin')
            ->allowedSorts(['id', 'uuid'])
            ->paginate(50);

        return view('admin.users.index', ['users' => $users]);
    }

    /**
     * Display new user page.
     */
    public function create(): View
    {
        return view('admin.users.new', [
            'languages' => $this->getAvailableLanguages(true),
        ]);
    }

    /**
     * Display user view page.
     */
    public function view(User $user): View
    {
        $billingProfile = BillingProfile::query()->firstWhere('user_id', $user->id);
        $billingWallet = BillingWallet::query()->firstWhere('user_id', $user->id);

        return view('admin.users.view', [
            'user' => $user,
            'billingProfile' => $billingProfile,
            'billingWallet' => $billingWallet,
            'languages' => $this->getAvailableLanguages(true),
        ]);
    }

    public function updateBillingProfile(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'company_name' => ['nullable', 'string', 'max:191'],
            'tax_id' => ['nullable', 'string', 'max:191'],
            'billing_email' => ['nullable', 'email', 'max:191'],
            'address_line1' => ['nullable', 'string', 'max:191'],
            'address_line2' => ['nullable', 'string', 'max:191'],
            'city' => ['nullable', 'string', 'max:191'],
            'state' => ['nullable', 'string', 'max:191'],
            'postcode' => ['nullable', 'string', 'max:191'],
            'country' => ['nullable', 'string', 'size:2'],
            'contact_first_name' => ['nullable', 'string', 'max:191'],
            'contact_last_name' => ['nullable', 'string', 'max:191'],
            'phone' => ['nullable', 'string', 'max:32'],
        ]);

        $country = isset($data['country']) && is_string($data['country']) ? strtoupper($data['country']) : null;
        $meta = [
            'contact_first_name' => $data['contact_first_name'] ?? null,
            'contact_last_name' => $data['contact_last_name'] ?? null,
            'phone' => $data['phone'] ?? null,
        ];
        unset($data['contact_first_name'], $data['contact_last_name'], $data['phone']);
        $data['country'] = $country;
        $data['meta'] = $meta;

        BillingProfile::query()->updateOrCreate(['user_id' => $user->id], $data);
        $this->alert->success('Billing profile updated.')->flash();

        return redirect()->route('admin.users.view', $user->id);
    }

    public function deleteBillingProfile(User $user): RedirectResponse
    {
        BillingProfile::query()->where('user_id', $user->id)->delete();
        $this->alert->success('Billing profile deleted.')->flash();

        return redirect()->route('admin.users.view', $user->id);
    }

    public function billingAddressSuggestions(Request $request, User $user): JsonResponse
    {
        $data = $request->validate([
            'query' => ['required', 'string', 'min:5', 'max:191'],
        ]);
        $query = trim((string) $data['query']);
        $cacheKey = 'billing.admin_address_suggestions.' . sha1($query);

        $mapped = Cache::remember($cacheKey, now()->addMinutes(10), function () use ($query) {
            $response = Http::timeout(8)
                ->acceptJson()
                ->withHeaders([
                    'User-Agent' => (string) config('app.url', 'panel') . ' admin-billing-address-lookup',
                ])
                ->get('https://nominatim.openstreetmap.org/search', [
                    'format' => 'jsonv2',
                    'addressdetails' => 1,
                    'limit' => 8,
                    'q' => $query,
                ]);

            if (!$response->ok()) {
                return [];
            }

            return collect($response->json())
                ->map(function (array $item): array {
                    $address = (array) ($item['address'] ?? []);
                    $line1 = trim(implode(' ', array_filter([
                        $address['house_number'] ?? null,
                        $address['road'] ?? ($address['pedestrian'] ?? ($address['cycleway'] ?? null)),
                    ])));

                    return [
                        'label' => (string) ($item['display_name'] ?? $line1),
                        'line1' => $line1 ?: (string) ($item['name'] ?? ''),
                        'city' => (string) ($address['city'] ?? ($address['town'] ?? ($address['village'] ?? ($address['municipality'] ?? '')))),
                        'state' => (string) ($address['state'] ?? ($address['county'] ?? '')),
                        'postcode' => (string) ($address['postcode'] ?? ''),
                        'country' => strtoupper((string) ($address['country_code'] ?? '')),
                    ];
                })
                ->filter(fn (array $row) => $row['label'] !== '')
                ->values()
                ->all();
        });

        return new JsonResponse(['data' => $mapped]);
    }

    /**
     * Delete a user from the system.
     *
     * @throws \Exception
     * @throws DisplayException
     */
    public function delete(Request $request, User $user): RedirectResponse
    {
        if ($request->user()->is($user)) {
            throw new DisplayException(__('admin/user.exceptions.delete_self'));
        }

        $this->deletionService->handle($user);

        return redirect()->route('admin.users');
    }

    /**
     * Create a user.
     *
     * @throws \Exception
     * @throws \Throwable
     */
    public function store(NewUserFormRequest $request): RedirectResponse
    {
        $user = $this->creationService->handle($request->normalize());
        $this->alert->success($this->translator->get('admin/user.notices.account_created'))->flash();

        return redirect()->route('admin.users.view', $user->id);
    }

    /**
     * Update a user on the system.
     *
     * @throws \Pterodactyl\Exceptions\Model\DataValidationException
     * @throws \Pterodactyl\Exceptions\Repository\RecordNotFoundException
     */
    public function update(UserFormRequest $request, User $user): RedirectResponse
    {
        $this->updateService
            ->setUserLevel(User::USER_LEVEL_ADMIN)
            ->handle($user, $request->normalize());

        $this->alert->success(trans('admin/user.notices.account_updated'))->flash();

        return redirect()->route('admin.users.view', $user->id);
    }

    /**
     * Get a JSON response of users on the system.
     */
    public function json(Request $request): Model|Collection
    {
        $users = QueryBuilder::for(User::query())->allowedFilters(['email'])->paginate(25);

        // Handle single user requests.
        if ($request->query('user_id')) {
            $user = User::query()->findOrFail($request->input('user_id'));
            // @phpstan-ignore-next-line property.notFound
            $user->md5 = md5(strtolower($user->email));

            return $user;
        }

        return $users->map(function ($item) {
            // @phpstan-ignore-next-line property.notFound
            $item->md5 = md5(strtolower($item->email));

            return $item;
        });
    }
}
