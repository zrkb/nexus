<?php

namespace Nexus\Http\Requests;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;

abstract class NexusFormRequest extends FormRequest
{
    private $model;

    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [];
    }

    /**
     * Get the model bound to this request with withModel().
     *
     * @return \Illuminate\Database\Eloquent\Model|null
     */
    public function boundModel(): ?Model
    {
        return $this->model;
    }

    /**
     * Get the bound model, or resolve one from input on Laravel 13.44+.
     *
     * Called without a key it returns the model bound with withModel().
     * Called with a key it defers to Laravel's InteractsWithModels::model(),
     * which this method has to stay signature-compatible with.
     *
     * @deprecated Use boundModel() to read the bound model.
     *
     * @param  string|null  $key
     * @param  \Closure|string|null  $modelClass
     * @param  \Closure|null  $callback
     * @return \Illuminate\Database\Eloquent\Model|null
     */
    public function model($key = null, $modelClass = null, ?Closure $callback = null)
    {
        if ($key === null) {
            return $this->boundModel();
        }

        return parent::model($key, $modelClass, $callback);
    }

    /**
     * Bind the model this request acts on.
     *
     * @param  \Illuminate\Database\Eloquent\Model|null  $model
     * @return $this
     */
    public function withModel(?Model $model = null)
    {
        $this->model = $model;

        return $this;
    }

    /**
     * Persist the request to the repository.
     *
     * @return mixed
     */
    public function persist()
    {
        return true;
    }
}
